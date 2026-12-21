<?php

namespace Alsbury\Blog\Contracts;

use Laravel\Mcp\Server\Resource;
use Laravel\Mcp\Server\Tool;

/**
 * One area of an MCP server: its instructions, tools and resources. A host
 * server builds itself from the sections tagged `mcp.sections`.
 */
interface McpSection
{
    /**
     * Markdown instructions for this area, starting with a level-2 heading.
     */
    public function instructions(): string;

    /**
     * @return list<class-string<Tool>>
     */
    public function tools(): array;

    /**
     * @return list<class-string<Resource>>
     */
    public function resources(): array;
}
