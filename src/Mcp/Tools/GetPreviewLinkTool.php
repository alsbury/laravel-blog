<?php

namespace Alsbury\Blog\Mcp\Tools;

use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Support\PreviewLink;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get-preview-link')]
#[Description("A Post's Preview Link, which anyone can open without signing in, to read a Draft or Scheduled Post before it is published. It lasts for the life of the Post and survives Slug changes; on a Published Post it shows the public page.")]
#[IsReadOnly]
class GetPreviewLinkTool extends BlogTool
{
    public function shouldRegister(Request $request): bool
    {
        return $request->user()?->can('viewAny', Post::class) ?? false;
    }

    public function handle(Request $request): ResponseFactory
    {
        $post = $this->requestedPost($request);
        Gate::authorize('view', $post);
        $this->ensureIsNotDeleted($post);

        $shareableLink = PreviewLink::shareableFor($post);
        $previewLink = $shareableLink ?? PreviewLink::for($post);

        return $this->respond(
            $shareableLink === null
                ? "'{$post->title}' is a Published Post, so its Preview Link shows the public page: {$previewLink}"
                : "Anyone with this link can read the {$post->status->noun()} '{$post->title}' without signing in: {$previewLink}",
            ['post' => $this->postSummary($post), 'preview_link' => $previewLink],
        );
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
        return [
            'post' => $this->postObjectSchema($schema)->required(),
            'preview_link' => $schema->string()->required(),
        ];
    }
}
