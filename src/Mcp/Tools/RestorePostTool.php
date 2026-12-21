<?php

namespace Alsbury\Blog\Mcp\Tools;

use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Mcp\ToolCall;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('restore-post')]
#[Description('Restore a deleted Post. It always comes back as a Draft; previous_published_at is the date it had, so the Post can be republished with it after asking the User.')]
#[IsDestructive(false)]
class RestorePostTool extends BlogTool
{
    public function shouldRegister(Request $request): bool
    {
        return $request->user()?->can('restore', Post::class) ?? false;
    }

    public function handle(Request $request): ResponseFactory
    {
        $actor = $this->actor($request);

        return $this->record($actor, function (ToolCall $activity) use ($request): ResponseFactory {
            $activity->touching(['deleted']);

            $post = $this->requestedPost($request);
            $activity->about($post);

            Gate::authorize('restore', $post);

            if (! $post->trashed()) {
                throw ValidationException::withMessages(['post' => "'{$post->title}' is not deleted."]);
            }

            $previousPublishedAt = $this->isoDate($post->published_at);
            $wasScheduled = $post->published_at?->isFuture() ?? false;
            $post->restore();

            $changed = $previousPublishedAt === null ? ['deleted'] : ['deleted', 'published_at'];
            $activity->touching($changed);

            return $this->respond(
                $previousPublishedAt === null
                    ? "Restored '{$post->title}' as a Draft."
                    : sprintf(
                        "Restored '%s' as a Draft. It was %s %s; publish-post can republish it.",
                        $post->title,
                        $wasScheduled ? 'scheduled for' : 'published',
                        $previousPublishedAt,
                    ),
                [
                    'post' => $this->postDetails($post),
                    'changed' => $changed,
                    'previous_published_at' => $previousPublishedAt,
                ],
            );
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->postIdSchema($schema, "The deleted Post's id, from find-posts."),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function outputSchema(JsonSchema $schema): array
    {
        return [
            ...$this->writeOutputSchema($schema),
            'previous_published_at' => $schema->string()->nullable()->description('ISO 8601, Blog timezone. The published date the Post had before it was deleted; null if it was a Draft.')->required(),
        ];
    }
}
