<?php

namespace Alsbury\Blog\Support;

use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * Renders one namespaced embed type, such as `embed:video`. Returning null
 * leaves the fence to show as a standard Markdown code block.
 */
interface EmbedBlockHandler
{
    public function type(): string;

    public function render(FencedCode $node, ChildNodeRendererInterface $childRenderer): \Stringable|string|null;
}
