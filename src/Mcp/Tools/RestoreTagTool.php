<?php

namespace Alsbury\Blog\Mcp\Tools;

use Alsbury\Blog\Models\Tag;
use Alsbury\Blog\Mcp\ToolCall;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('restore-tag')]
#[Description('Restore a deleted Tag. It shows again on every Post that kept it, and its archive page returns.')]
#[IsDestructive(false)]
class RestoreTagTool extends BlogTool
{
    public function shouldRegister(Request $request): bool
    {
        return $request->user()?->can('restore', Tag::class) ?? false;
    }

    public function handle(Request $request): ResponseFactory
    {
        $actor = $this->actor($request);

        return $this->record($actor, function (ToolCall $activity) use ($request): ResponseFactory {
            $activity->touching(['deleted']);

            $tag = $this->requestedTag($request);
            $activity->about($tag);

            Gate::authorize('restore', $tag);

            if (! $tag->trashed()) {
                throw ValidationException::withMessages(['tag' => "The Tag '{$tag->name}' is not deleted."]);
            }

            $tag->restore();
            $details = $this->tagDetails($tag);

            return $this->respond(
                "Restored the Tag '{$tag->name}'; {$this->publishedPostsClause($details['published_posts'])} again.",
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
            ...$this->tagIdSchema($schema, "The deleted Tag's id, from find-tags with include_deleted."),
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
