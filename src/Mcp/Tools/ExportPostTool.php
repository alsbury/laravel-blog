<?php

namespace Alsbury\Blog\Mcp\Tools;

use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Support\PostDocument;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('export-post')]
#[Description('A Post as a Post Document: Markdown with YAML front matter, the format import-post reads and the dashboard downloads. The Post is found by its id, from find-posts.')]
#[IsReadOnly]
class ExportPostTool extends BlogTool
{
    public function shouldRegister(Request $request): bool
    {
        return $request->user()?->can('viewAny', Post::class) ?? false;
    }

    public function handle(Request $request, PostDocument $postDocument): ResponseFactory
    {
        $post = $this->requestedPost($request);
        Gate::authorize('view', $post);

        return $this->respond("'{$post->title}' as a Post Document.", [
            'post' => $this->postSummary($post),
            'filename' => "{$post->slug}.md",
            'document' => $postDocument->render($post),
        ]);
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
            'filename' => $schema->string()->description('The file name the dashboard downloads it as.')->required(),
            'document' => $schema->string()->description('Markdown with YAML front matter.')->required(),
        ];
    }
}
