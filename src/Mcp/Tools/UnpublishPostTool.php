<?php

namespace Alsbury\Blog\Mcp\Tools;

use Alsbury\Blog\Actions\SavePost;
use Alsbury\Blog\Enums\PostStatus;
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

#[Name('unpublish-post')]
#[Description('Return a Published or Scheduled Post to a Draft, taking it off the Blog and clearing its published date. Confirm with the User first, naming the Post.')]
#[IsDestructive]
class UnpublishPostTool extends BlogTool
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

            Gate::authorize('publish', Post::class);

            $this->ensureIsNotDeleted($post);

            if ($post->status === PostStatus::Draft) {
                throw ValidationException::withMessages(['post' => "'{$post->title}' is already a Draft."]);
            }

            $post = $savePost->handle($actor, $post, ['published_at' => null], agentConnectionId: $actor->agentConnectionId());

            return $this->respond(
                "Unpublished '{$post->title}'; it is a Draft again.",
                ['post' => $this->postDetails($post), 'changed' => ['published_at']],
            );
        });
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
        return $this->writeOutputSchema($schema);
    }
}
