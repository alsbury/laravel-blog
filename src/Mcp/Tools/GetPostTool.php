<?php

namespace Alsbury\Blog\Mcp\Tools;

use Alsbury\Blog\Models\Post;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get-post')]
#[Description('Read one Post, by its id from find-posts: its Markdown body, Excerpt, SEO fields, Tags, Featured and Inline Images with alt text, public URL, Preview Link for a Draft or Scheduled Post, Author, image markers, and every problem that would block publishing it.')]
#[IsReadOnly]
class GetPostTool extends BlogTool
{
    public function shouldRegister(Request $request): bool
    {
        return $request->user()?->can('viewAny', Post::class) ?? false;
    }

    public function handle(Request $request): ResponseFactory
    {
        $post = $this->requestedPost($request);
        Gate::authorize('view', $post);

        return $this->respond(
            sprintf("'%s' is a %s%s.", $post->title, $post->trashed() ? 'deleted ' : '', $post->status->noun()),
            $this->postDetails($post),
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
        return $this->postDetailsSchema($schema);
    }
}
