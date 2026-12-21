<?php

namespace Alsbury\Blog\Mcp\Tools;

use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Support\PostRevisionList;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get-post-revision')]
#[Description("Read one of a Post's Revisions: its content as that save left it, a diff of each field against the Revision before it (or against the current Post with compare \"current\"), and a preview_url where the signed-in User can see it in the Post layout.")]
#[IsReadOnly]
class GetPostRevisionTool extends BlogTool
{
    public function shouldRegister(Request $request): bool
    {
        return $request->user()?->can('viewAny', Post::class) ?? false;
    }

    public function handle(Request $request, PostRevisionList $revisionList): ResponseFactory
    {
        $post = $this->requestedPost($request);
        $validated = $request->validate([
            'revision' => ['required', 'integer'],
            'compare' => ['in:previous,current'],
        ]);

        Gate::authorize('view', $post);
        $revision = $this->findRevision($post, (int) $validated['revision']);

        $summary = collect($revisionList->summaries($post))->firstWhere('id', $revision->id);
        $diff = $revisionList->diff($post, $revision, againstCurrent: ($validated['compare'] ?? 'previous') === 'current');

        return $this->respond(
            sprintf(
                "The Revision of '%s' from %s %s.",
                $post->title,
                $summary['created_at'],
                $summary['changed'] === [] ? 'changed nothing' : 'changed '.implode(', ', $summary['changed']),
            ),
            [
                'revision' => $summary,
                'snapshot' => $revision->snapshot(),
                'diff' => Arr::except($diff, 'revision_id'),
                'preview_url' => $post->trashed() ? null : route('blog.show', ['slug' => $post->slug, 'revision' => $revision->id]),
            ],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->postIdSchema($schema),
            'revision' => $schema->integer()->description('The Revision id, from find-post-revisions.')->required(),
            'compare' => $schema->string()->enum(['previous', 'current'])->default('previous')->description('Diff against the Revision before it, or against the current Post.'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'revision' => $schema->object($this->revisionSummarySchema($schema))->required(),
            'snapshot' => $schema->object([
                'title' => $schema->string()->required(),
                'slug' => $schema->string()->required(),
                'excerpt' => $schema->string()->nullable()->required(),
                'body' => $schema->string()->description('Markdown.')->required(),
                'meta_description' => $schema->string()->nullable()->required(),
                'canonical_url' => $schema->string()->nullable()->required(),
                'featured_image_id' => $schema->integer()->nullable()->required(),
                'featured_image_alt' => $schema->string()->nullable()->required(),
                'social_image_id' => $schema->integer()->nullable()->required(),
                'social_image_alt' => $schema->string()->nullable()->required(),
                'tags' => $schema->array()->items($schema->string())->required(),
            ])->description("The Post's content as this save left it.")->required(),
            'diff' => $schema->object([
                'compare' => $schema->string()->enum(['previous', 'current'])->required(),
                'fields' => $schema->array()->items($schema->object([
                    'field' => $schema->string()->required(),
                    'diff' => $schema->string()->description('A unified diff, from the older content to the newer.')->required(),
                ]))->description('Only the fields that differ.')->required(),
            ])->required(),
            'preview_url' => $schema->string()->nullable()->description('Opens for the signed-in User only. Null while the Post is deleted.')->required(),
        ];
    }
}
