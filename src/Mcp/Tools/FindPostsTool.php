<?php

namespace Alsbury\Blog\Mcp\Tools;

use Alsbury\Blog\Enums\PostListFilter;
use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Models\Tag;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('find-posts')]
#[Description('Find Posts, ten per page: by words in the title, Excerpt, body, Tag names or current Slug, by status, or by Tag. Lists Drafts first, then by published date, newest first. Deleted Posts appear only with status "deleted". Each result has the id that get-post and the other Post tools take.')]
#[IsReadOnly]
class FindPostsTool extends BlogTool
{
    private const int PER_PAGE = 10;

    public function shouldRegister(Request $request): bool
    {
        return $request->user()?->can('viewAny', Post::class) ?? false;
    }

    public function handle(Request $request): ResponseFactory
    {
        Gate::authorize('viewAny', Post::class);

        $validated = $request->validate([
            'query' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::enum(PostListFilter::class)],
            'tag' => ['nullable', 'string', 'max:255'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = trim((string) ($validated['query'] ?? ''));
        $tag = filled($validated['tag'] ?? null) ? $this->tagNamed($validated['tag']) : null;

        $posts = Post::query()
            ->with('tags')
            ->when(PostListFilter::tryFrom((string) ($validated['status'] ?? '')), fn (Builder $posts, PostListFilter $filter) => $filter->apply($posts))
            ->when($query !== '', fn (Builder $posts) => $posts->matchingSearch($query))
            ->when($tag, fn (Builder $posts, Tag $tag) => $posts->whereIn('posts.id', $tag->posts()->select('posts.id')))
            ->draftsThenNewest()
            ->paginate(self::PER_PAGE, page: (int) ($validated['page'] ?? 1));

        $total = $posts->total();

        return $this->respond(
            $total === 0
                ? 'Found no Posts.'
                : sprintf('Found %d %s; page %d of %d.', $total, Str::plural('Post', $total), $posts->currentPage(), $posts->lastPage()),
            [
                'posts' => $posts->getCollection()->map(fn (Post $post): array => $this->postSummary($post))->all(),
                'page' => $posts->currentPage(),
                'last_page' => $posts->lastPage(),
                'total' => $total,
            ],
        );
    }

    /**
     * The Tag a name or Slug names, for the `tag` filter. Deleted Tags are
     * found too. Unlike {@see BlogTool::findTag()}, which takes only an id,
     * this matches the name or Slug a User would say.
     *
     * @throws ValidationException
     */
    private function tagNamed(string $reference): Tag
    {
        $reference = trim($reference);

        return Tag::withTrashed()->where(fn (Builder $tags) => $tags->named($reference)->orWhere('slug', Str::lower($reference)))->first()
            ?? throw ValidationException::withMessages(['tag' => "No Tag has the name or Slug '{$reference}'."]);
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('Text to find in the title, Excerpt, body, Tag names or current Slug, ignoring case.'),
            'status' => $schema->string()->enum(array_column(PostListFilter::cases(), 'value'))->description('Only Posts with this status. Without it, every Post that is not deleted.'),
            'tag' => $schema->string()->description('Only Posts with this Tag, by name or Slug.'),
            'page' => $schema->integer()->min(1)->description('The page of results, from 1.'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'posts' => $schema->array()->items($this->postObjectSchema($schema))->required(),
            'page' => $schema->integer()->required(),
            'last_page' => $schema->integer()->required(),
            'total' => $schema->integer()->required(),
        ];
    }
}
