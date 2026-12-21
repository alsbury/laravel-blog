<?php

namespace Alsbury\Blog\Support;

use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * An ordered fall-through checker for a fenced code block that is not a
 * namespaced embed. Returning null lets the next checker try.
 */
interface FencedBlockChecker
{
    public function render(FencedCode $node, string $language, ChildNodeRendererInterface $childRenderer): \Stringable|string|null;
}
