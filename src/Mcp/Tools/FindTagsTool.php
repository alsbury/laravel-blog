<?php

namespace Alsbury\Blog\Mcp\Tools;

use Alsbury\Blog\Models\Tag;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('find-tags')]
#[Description('List every Tag by name, with how many Posts have it and how many of those are Published. Deleted Tags appear only with include_deleted, marked as deleted. Each result has the id that rename-tag, delete-tag and restore-tag take.')]
#[IsReadOnly]
class FindTagsTool extends BlogTool
{
    public function shouldRegister(Request $request): bool
    {
        return $request->user()?->can('viewAny', Tag::class) ?? false;
    }

    public function handle(Request $request): ResponseFactory
    {
        Gate::authorize('viewAny', Tag::class);

        $validated = $request->validate([
            'include_deleted' => ['boolean'],
        ]);

        $tags = Tag::query()
            ->when($validated['include_deleted'] ?? false, fn (Builder $tags) => $tags->withTrashed())
            ->withCount(['posts', 'publishedPosts'])
            ->orderBy('name')
            ->get();

        $deleted = $tags->filter(fn (Tag $tag): bool => $tag->trashed())->count();

        $summary = sprintf('Found %d %s', $tags->count(), Str::plural('Tag', $tags->count()));

        if ($deleted > 0) {
            $summary .= ", {$deleted} of them deleted";
        }

        return $this->respond(
            $tags->isEmpty() ? 'Found no Tags.' : "{$summary}.",
            [
                'tags' => $tags->map(fn (Tag $tag): array => [
                    'id' => $tag->id,
                    'name' => $tag->name,
                    'slug' => $tag->slug,
                    'deleted' => $tag->trashed(),
                    'posts' => $tag->posts_count,
                    'published_posts' => $tag->published_posts_count,
                ])->all(),
            ],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'include_deleted' => $schema->boolean()->description('Also list deleted Tags, to find one for restore-tag.'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'tags' => $schema->array()->items($schema->object([
                'id' => $schema->integer()->required(),
                'name' => $schema->string()->required(),
                'slug' => $schema->string()->required(),
                'deleted' => $schema->boolean()->required(),
                'posts' => $schema->integer()->description('Posts with this Tag, whatever their status.')->required(),
                'published_posts' => $schema->integer()->description('Published Posts with this Tag, as readers see it.')->required(),
            ]))->required(),
        ];
    }
}
