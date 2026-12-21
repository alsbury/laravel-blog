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

#[Name('delete-post')]
#[Description('Delete a Post of any status, taking it off the Blog. It is kept, and restore-post brings it back as a Draft. Confirm with the User first, naming the Post.')]
#[IsDestructive]
class DeletePostTool extends BlogTool
{
    public function shouldRegister(Request $request): bool
    {
        return $request->user()?->can('delete', Post::class) ?? false;
    }

    public function handle(Request $request): ResponseFactory
    {
        $actor = $this->actor($request);

        return $this->record($actor, function (ToolCall $activity) use ($request): ResponseFactory {
            $activity->touching(['deleted']);

            $post = $this->requestedPost($request);
            $activity->about($post);

            Gate::authorize('delete', $post);

            if ($post->trashed()) {
                throw ValidationException::withMessages(['post' => "'{$post->title}' is already deleted."]);
            }

            $post->delete();

            return $this->respond(
                "Deleted '{$post->title}'. restore-post brings it back as a Draft.",
                ['post' => $this->postDetails($post), 'changed' => ['deleted']],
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
