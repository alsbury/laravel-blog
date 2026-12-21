<?php

namespace Alsbury\Blog\Mcp\Tools;

use Alsbury\Blog\Actions\SavePost;
use Alsbury\Blog\Enums\PostStatus;
use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Mcp\ToolCall;
use Alsbury\Blog\Support\BlogDate;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('publish-post')]
#[Description('Publish a Draft now, or schedule it for a later time; reschedule a Scheduled Post, or publish it early. A past time backdates the Post. A Published Post must be unpublished first. Readers may see the Post at once, so confirm with the User first, naming the Post and the date and time.')]
#[IsDestructive]
class PublishPostTool extends BlogTool
{
    public function shouldRegister(Request $request): bool
    {
        return $request->user()?->can('publish', Post::class) ?? false;
    }

    public function handle(Request $request, SavePost $savePost): ResponseFactory
    {
        $actor = $this->actor($request);

        return $this->record($actor, function (ToolCall $activity) use ($request, $savePost, $actor): ResponseFactory {
            $activity->touching(['published_at']);

            $post = $this->requestedPost($request);
            $activity->about($post);

            $request->validate([
                'at' => ['nullable', 'string', 'date_format:'.implode(',', BlogDate::ISO_FORMATS)],
            ], [
                'at.date_format' => 'The at field must be an ISO 8601 date and time, such as 2026-11-03T09:00 or 2026-11-03T09:00:00-08:00.',
            ]);

            Gate::authorize('publish', Post::class);
            $this->ensureCanBePublished($post);

            $at = $request->filled('at') ? BlogDate::fromIso($request->string('at')->value()) : CarbonImmutable::now();
            $post = $savePost->handle($actor, $post, ['published_at' => $at], agentConnectionId: $actor->agentConnectionId());

            return $this->respond(
                $post->status === PostStatus::Scheduled
                    ? sprintf("Scheduled '%s' for %s.", $post->title, $this->isoDate($post->published_at))
                    : sprintf("Published '%s' at %s.", $post->title, $this->isoDate($post->published_at)),
                ['post' => $this->postDetails($post), 'changed' => ['at']],
            );
        });
    }

    /**
     * @throws ValidationException
     */
    private function ensureCanBePublished(Post $post): void
    {
        $this->ensureIsNotDeleted($post);

        if ($post->status === PostStatus::Published) {
            throw ValidationException::withMessages(['post' => "'{$post->title}' is already published; unpublish it first to change its date."]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->postIdSchema($schema, "The Draft or Scheduled Post's id, from find-posts."),
            'at' => $schema->string()->description('When to publish, in ISO 8601. Without an offset it is read in the Blog timezone, '.config('blog.timezone').'. A future time schedules the Post; a past one backdates it. Leave out to publish now.'),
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
