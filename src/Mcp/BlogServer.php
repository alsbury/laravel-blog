<?php

namespace Alsbury\Blog\Mcp;

use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Version;

/**
 * A ready-made MCP server with only the Blog section, for a site without an
 * MCP server of its own. Mount it with Mcp::web() behind the site's own
 * auth middleware.
 */
#[Version('1.0.0')]
class BlogServer extends Server
{
    protected string $name = 'Blog';

    protected function boot(): void
    {
        $section = new BlogMcpSection;

        $this->name = (string) config('blog.mcp.server_label', 'Blog') ?: 'Blog';
        $this->instructions = "Manage the Blog on behalf of the signed-in User.\n\n".$section->instructions();
        $this->tools = $section->tools();
        $this->resources = $section->resources();
    }
}
