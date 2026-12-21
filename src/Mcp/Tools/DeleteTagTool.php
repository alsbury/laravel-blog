<?php

namespace Alsbury\Blog\Mcp\Tools;

use Alsbury\Blog\Models\Tag;
use Alsbury\Blog\Mcp\ToolCall;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('delete-tag')]
#[Description('Delete a Tag. It disappears from the public site, and its archive page with it, but stays on its Posts; restore-tag brings it back. Confirm with the User first, naming the Tag.')]
#[IsDestructive]
class DeleteTagTool extends BlogTool
{
    public function shouldRegister(Request $request): bool
    {
        return $request->user()?->can('delete', Tag::class) ?? false;
    }

    public function handle(Request $request): ResponseFactory
    {
        $actor = $this->actor($request);

        return $this->record($actor, function (ToolCall $activity) use ($request): ResponseFactory {
            $activity->touching(['deleted']);

            $tag = $this->requestedTag($request);
            $activity->about($tag);

            Gate::authorize('delete', $tag);

            if ($tag->trashed()) {
                throw ValidationException::withMessages(['tag' => "The Tag '{$tag->name}' is already deleted."]);
            }

            $tag->delete();
            $details = $this->tagDetails($tag);

            return $this->respond(
                sprintf("Deleted the Tag '%s'. It stays on its %d %s, hidden from readers, and restore-tag brings it back.", $tag->name, $details['posts'], Str::plural('Post', $details['posts'])),
                ['tag' => $details, 'changed' => ['deleted']],
            );
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->tagIdSchema($schema),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function outputSchema(JsonSchema $schema): array
    {
        return $this->tagWriteOutputSchema($schema);
    }
}
