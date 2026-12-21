<?php

namespace Alsbury\Blog\Mcp\Tools;

use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Support\PostRevisionList;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('find-post-revisions')]
#[Description("List a Post's Revisions, newest first: one for each save that changed its content, with who saved it, through which Agent, and the fields it changed. Read one with get-post-revision.")]
#[IsReadOnly]
class FindPostRevisionsTool extends BlogTool
{
    public function shouldRegister(Request $request): bool
    {
        return $request->user()?->can('viewAny', Post::class) ?? false;
    }

    public function handle(Request $request, PostRevisionList $revisionList): ResponseFactory
    {
        $post = $this->requestedPost($request);
        Gate::authorize('view', $post);

        $revisions = $revisionList->summaries($post);

        return $this->respond(
            match (count($revisions)) {
                0 => "'{$post->title}' has no Revisions.",
                1 => "'{$post->title}' has 1 Revision, from {$revisions[0]['created_at']}.",
                default => sprintf("'%s' has %d Revisions; the newest is from %s.", $post->title, count($revisions), $revisions[0]['created_at']),
            },
            ['post' => $this->postSummary($post), 'revisions' => $revisions],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->postIdSchema($schema),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'post' => $this->postObjectSchema($schema)->required(),
            'revisions' => $schema->array()->items($schema->object($this->revisionSummarySchema($schema)))->description('Newest first.')->required(),
        ];
    }
}
