<?php

namespace Alsbury\Blog\Mcp\Tools;

use Alsbury\Blog\Actions\RestorePostRevision;
use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Models\PostRevision;
use Alsbury\Blog\Mcp\ToolCall;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('restore-post-revision')]
#[Description("Put a Post's content back as one of its Revisions recorded it, as a new save that can itself be undone. The Post keeps its current Slug and published date. Tags deleted or renamed since are left off and listed in dropped_tags. On a Scheduled or Published Post readers see the change at once, so confirm with the User first, naming the Post and the Revision's date.")]
#[IsDestructive]
class RestorePostRevisionTool extends BlogTool
{
    public function shouldRegister(Request $request): bool
    {
        return $request->user()?->can('create', Post::class) ?? false;
    }

    public function handle(Request $request, RestorePostRevision $restorePostRevision): ResponseFactory
    {
        $actor = $this->actor($request);

        return $this->record($actor, function (ToolCall $activity) use ($request, $restorePostRevision, $actor): ResponseFactory {
            $post = $this->requestedPost($request);
            $request->validate(['revision' => ['required', 'integer']]);
            $activity->about($post);

            $this->authorizeRestore($post);
            $this->ensureIsNotDeleted($post);
            $revision = $this->findRevision($post, $request->integer('revision'));
            $before = PostRevision::snapshotOf($post);
            $activity->touching(PostRevision::changedFields($before, [...$revision->snapshot(), 'slug' => $post->slug]));

            ['post' => $post, 'dropped_tags' => $droppedTags] = $restorePostRevision->handle($actor, $post, $revision, $actor->agentConnectionId());
            $changed = PostRevision::changedFields($before, PostRevision::snapshotOf($post));
            $activity->touching($changed);

            $summary = $changed === []
                ? "'{$post->title}' already matches Revision {$revision->id}."
                : sprintf("Restored '%s' to Revision %d: %s.", $post->title, $revision->id, implode(', ', $changed));

            if ($droppedTags !== []) {
                $summary .= ' Tags left off, deleted or renamed since: '.implode(', ', $droppedTags).'.';
            }

            return $this->respond($summary, [
                'post' => $this->postDetails($post),
                'changed' => $changed,
                'dropped_tags' => $droppedTags,
            ]);
        });
    }

    /**
     * Restoring onto a Scheduled or Published Post also needs permission to
     * publish, and the refusal says so.
     *
     * @throws AuthorizationException
     */
    private function authorizeRestore(Post $post): void
    {
        if (Gate::allows('restoreRevision', $post)) {
            return;
        }

        Gate::authorize('update', $post);

        throw new AuthorizationException("'{$post->title}' is a {$post->status->noun()}; restoring a Revision onto it needs permission to publish Posts.");
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->postIdSchema($schema),
            'revision' => $schema->integer()->description('The Revision id, from find-post-revisions.')->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function outputSchema(JsonSchema $schema): array
    {
        return [
            ...$this->writeOutputSchema($schema),
            'dropped_tags' => $schema->array()->items($schema->string())->description('Tag names the Revision had that no Tag holds now, because the Tag was deleted or renamed since. They were left off.')->required(),
        ];
    }
}
