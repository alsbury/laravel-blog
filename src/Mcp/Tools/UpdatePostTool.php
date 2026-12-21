<?php

namespace Alsbury\Blog\Mcp\Tools;

use Alsbury\Blog\Actions\SavePost;
use Alsbury\Blog\Enums\PostStatus;
use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Models\PostRevision;
use Alsbury\Blog\Mcp\ToolCall;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('update-post')]
#[Description('Change a Scheduled or Published Post, sending only the fields that change. For a long body, send body_edits instead of the whole body. Readers see the change at once, so confirm with the User first, naming the Post and what will change. Drafts are changed with update-draft; the published date with publish-post.')]
#[IsDestructive]
class UpdatePostTool extends BlogTool
{
    public function shouldRegister(Request $request): bool
    {
        $user = $request->user();

        return $user !== null && $user->can('create', Post::class) && $user->can('publish', Post::class);
    }

    public function handle(Request $request, SavePost $savePost): ResponseFactory
    {
        $actor = $this->actor($request);

        return $this->record($actor, function (ToolCall $activity) use ($request, $savePost, $actor): ResponseFactory {
            $activity->touching(array_values(array_diff(array_keys($request->all()), ['id'])));

            $post = $this->requestedPost($request);
            $activity->about($post);

            Gate::authorize('update', $post);
            Gate::authorize('publish', Post::class);
            $this->ensureIsScheduledOrPublished($post);

            $validated = $request->validate($this->updateRules($post), $this->updateMessages());

            $noun = $post->status->noun();
            $before = PostRevision::snapshotOf($post);
            $post = $savePost->handle($actor, $post, $this->updateChanges($post, $validated), agentConnectionId: $actor->agentConnectionId());
            $changed = PostRevision::changedFields($before, PostRevision::snapshotOf($post));
            $activity->touching($changed);

            return $this->respond(
                $changed === []
                    ? "Nothing changed in the {$noun} '{$post->title}'."
                    : sprintf("Updated the %s '%s': %s.", $noun, $post->title, implode(', ', $changed)),
                ['post' => $this->postDetails($post), 'changed' => $changed],
            );
        });
    }

    /**
     * @throws ValidationException
     */
    private function ensureIsScheduledOrPublished(Post $post): void
    {
        $this->ensureIsNotDeleted($post);

        if ($post->status === PostStatus::Draft) {
            throw ValidationException::withMessages(['post' => "'{$post->title}' is a Draft; use update-draft to change it."]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->postIdSchema($schema, "The Scheduled or Published Post's id, from find-posts."),
            ...$this->updateSchema($schema),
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
