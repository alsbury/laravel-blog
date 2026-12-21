<?php

namespace Alsbury\Blog\Support;

use InvalidArgumentException;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Util\HtmlElement;
use League\CommonMark\Util\Xml;

/**
 * Renders a Video Block (a fenced code block whose language is `embed:video`)
 * as a responsive player. Invalid settings show as a standard code block.
 */
final class VideoBlockRenderer implements EmbedBlockHandler
{
    public function type(): string
    {
        return 'video';
    }

    public static function isVideoBlock(Node $node): bool
    {
        return FencedBlockDispatcher::isEmbed($node, 'video');
    }

    public function render(FencedCode $node, ChildNodeRendererInterface $childRenderer): ?\Stringable
    {
        try {
            $video = VideoEmbed::fromBlock($node->getLiteral());
        } catch (InvalidArgumentException) {
            return null;
        }

        $player = new HtmlElement('div', ['class' => 'video-embed-frame'], new HtmlElement('iframe', [
            'src' => $video->embedUrl(),
            'title' => $video->title,
            'loading' => 'lazy',
            'allow' => 'accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share',
            'referrerpolicy' => 'strict-origin-when-cross-origin',
            'allowfullscreen' => true,
        ], ''));

        $contents = [$player];

        if ($video->caption !== null) {
            $contents[] = new HtmlElement('figcaption', [], Xml::escape($video->caption));
        }

        return new HtmlElement('figure', ['class' => 'video-embed'], $contents);
    }
}
