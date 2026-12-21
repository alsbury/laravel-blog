<?php

namespace Alsbury\Blog\Mcp\Tools;

use Alsbury\Blog\Actions\SaveTag;
use Alsbury\Blog\Models\Tag;
use Alsbury\Blog\Mcp\ToolCall;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('rename-tag')]
#[Description('Rename a Tag, change its Slug, or both. Reports how many Published Posts show the Tag, so the User knows the reach of the change. Changing the Slug moves the Tag\'s archive page.')]
#[IsDestructive(false)]
class RenameTagTool extends BlogTool
{
    public function shouldRegister(Request $request): bool
    {
        return $request->user()?->can('update', Tag::class) ?? false;
    }

    public function handle(Request $request, SaveTag $saveTag): ResponseFactory
    {
        $actor = $this->actor($request);

        return $this->record($actor, function (ToolCall $activity) use ($request, $saveTag): ResponseFactory {
            $activity->touching(array_values(array_intersect(['name', 'slug'], array_keys($request->all()))));

            $tag = $this->requestedTag($request);
            $activity->about($tag);

            $validated = $request->validate([
                'name' => ['required_without:slug', 'string'],
                'slug' => ['string'],
            ], [
                'name.required_without' => 'Send a new name, a new slug, or both.',
            ]);

            Gate::authorize('update', $tag);

            if ($tag->trashed()) {
                throw ValidationException::withMessages(['tag' => "The Tag '{$tag->name}' is deleted; restore it first."]);
            }

            $oldName = $tag->name;
            $saveTag->handle($tag, Arr::only($validated, ['name', 'slug']));
            $changed = array_values(array_intersect(['name', 'slug'], array_keys($tag->getChanges())));
            $activity->touching($changed);

            $details = $this->tagDetails($tag);
            $reach = $this->publishedPostsClause($details['published_posts']).'.';

            return $this->respond(
                match (true) {
                    $changed === [] => "Nothing changed in the Tag '{$tag->name}'.",
                    $changed === ['name'] => "Renamed the Tag '{$oldName}' to '{$tag->name}'; {$reach}",
                    default => sprintf("Changed the Tag '%s': %s; %s", $oldName, implode(', ', $changed), $reach),
                },
                ['tag' => $details, 'changed' => $changed],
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
            'name' => $schema->string()->description('The new name, up to '.Tag::MAX_NAME_LENGTH.' characters.'),
            'slug' => $schema->string()->description('The new Slug: lowercase words joined by hyphens.'),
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
