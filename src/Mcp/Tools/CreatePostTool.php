<?php

namespace Alsbury\Blog\Mcp\Tools;

use Alsbury\Blog\Actions\SavePost;
use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Models\PostRevision;
use Alsbury\Blog\Mcp\ToolCall;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('create-post')]
#[Description('Create a Draft. Only the title is required; the Slug comes from the title when none is given. Never publishes.')]
#[IsDestructive(false)]
class CreatePostTool extends BlogTool
{
    public function shouldRegister(Request $request): bool
    {
        return $request->user()?->can('create', Post::class) ?? false;
    }

    public function handle(Request $request, SavePost $savePost): ResponseFactory
    {
        $actor = $this->actor($request);

        return $this->record($actor, function (ToolCall $activity) use ($request, $savePost, $actor): ResponseFactory {
            $activity->titled($request->string('title')->value())->touching(array_keys($request->all()));

            Gate::authorize('create', Post::class);

            $changes = $request->validate([
                'title' => ['required', 'string'],
                'slug' => ['nullable', 'string'],
                'excerpt' => ['nullable', 'string'],
                'body' => ['nullable', 'string'],
                'meta_description' => ['nullable', 'string'],
                'canonical_url' => ['nullable', 'string'],
                'tags' => ['array'],
                'published_at' => ['prohibited'],
            ], [
                'published_at.prohibited' => 'A new Post is always a Draft; use publish-post to publish it.',
            ]);

            $before = PostRevision::snapshotOf(new Post(['title' => '', 'slug' => '', 'body' => '']));
            $post = $savePost->handle($actor, null, $changes, agentConnectionId: $actor->agentConnectionId());
            $changed = PostRevision::changedFields($before, PostRevision::snapshotOf($post));
            $activity->about($post)->touching($changed);

            return $this->respond(
                "Created the Draft '{$post->title}'.",
                ['post' => $this->postDetails($post), 'changed' => $changed],
            );
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->required(),
            'slug' => $schema->string()->description('Lowercase words joined by hyphens. Generated from the title when left out.'),
            'excerpt' => $schema->string()->description('The short summary shown in lists, up to 200 characters. Required to publish.'),
            'body' => $schema->string()->description('Markdown.'),
            'meta_description' => $schema->string()->description('For search results, up to 300 characters.'),
            'canonical_url' => $schema->string()->description('Where the Post was first published, if elsewhere.'),
            'tags' => $schema->array()->items($schema->string())->description('Tag names. New names create Tags.'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function outputSchema(JsonSchema $schema): array
    {
        return $this->writeOutputSchema($schema);
    }
}
