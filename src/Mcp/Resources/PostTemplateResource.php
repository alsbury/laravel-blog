<?php

namespace Alsbury\Blog\Mcp\Resources;

use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Support\PostDocument;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\MimeType;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Uri;
use Laravel\Mcp\Server\Resource;

#[Name('post-template')]
#[Uri('blog://post-template')]
#[MimeType('text/markdown')]
#[Description('The Post Document template: a sample Post with every field import-post reads, each explained. Write new Posts in this format.')]
class PostTemplateResource extends Resource
{
    public function shouldRegister(Request $request): bool
    {
        return $request->user()?->can('create', Post::class) ?? false;
    }

    public function handle(PostDocument $postDocument): Response
    {
        Gate::authorize('create', Post::class);

        return Response::text($postDocument->template());
    }
}
