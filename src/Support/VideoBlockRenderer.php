<?php

namespace Alsbury\Blog\Support;

use InvalidArgumentException;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\CommonMark\Renderer\Block\FencedCodeRenderer;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;
use League\CommonMark\Util\HtmlElement;
use League\CommonMark\Util\Xml;

/**
 * Renders a Video Block (a fenced code block whose language is `video`) as a
 * responsive player. Any other fenced code block, or a Video Block whose
 * settings are invalid, falls back to CommonMark's code block renderer.
 */
final class VideoBlockRenderer implements NodeRendererInterface
{
    private readonly FencedCodeRenderer $fallback;

    public function __construct()
    {
        $this->fallback = new FencedCodeRenderer;
    }

    public static function isVideoBlock(Node $node): bool
    {
        return $node instanceof FencedCode && ($node->getInfoWords()[0] ?? '') === VideoEmbed::LANGUAGE;
    }

    public function render(Node $node, ChildNodeRendererInterface $childRenderer): \Stringable
    {
        if (! $node instanceof FencedCode) {
            throw new InvalidArgumentException('Expected a fenced code node, got '.$node::class.'.');
        }

        if (! self::isVideoBlock($node)) {
            return $this->fallback->render($node, $childRenderer);
        }

        try {
            $video = VideoEmbed::fromBlock($node->getLiteral());
        } catch (InvalidArgumentException) {
            return $this->fallback->render($node, $childRenderer);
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
