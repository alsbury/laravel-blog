<?php

namespace Alsbury\Blog\Support;

use InvalidArgumentException;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Util\HtmlElement;
use League\CommonMark\Util\Xml;

/**
 * Renders an Image Block as a responsive image, with an optional caption.
 * Invalid settings, or a url that is not an upload in use, show as code.
 */
final readonly class ImageBlockRenderer implements EmbedBlockHandler
{
    public function __construct(private ResponsiveImageRenderer $images) {}

    public function type(): string
    {
        return ImageBlock::TYPE;
    }

    public function render(FencedCode $node, ChildNodeRendererInterface $childRenderer): ?\Stringable
    {
        try {
            $block = ImageBlock::fromBlock($node->getLiteral());
        } catch (InvalidArgumentException) {
            return null;
        }

        $image = $this->images->imageAt($block->url);

        if ($image === null) {
            return null;
        }

        $contents = [new HtmlElement('img', ResponsiveImageRenderer::attributes($image, $block->alt, ResponsiveImageRenderer::SIZES), '', true)];

        if ($block->caption !== null) {
            $contents[] = new HtmlElement('figcaption', [], Xml::escape($block->caption));
        }

        return new HtmlElement('figure', ['class' => 'post-image'], $contents);
    }
}
