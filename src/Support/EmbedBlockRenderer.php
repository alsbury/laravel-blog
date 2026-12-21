<?php

namespace Alsbury\Blog\Support;

use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;

/**
 * Renders an Embed Block (a fenced code block whose language is `embed`) as
 * the raw HTML it holds, such as a social post, map or form a provider gives
 * as an embed code. Raw HTML anywhere else in a body is still stripped.
 *
 * The HTML is wrapped in a template element so nothing in it runs where it
 * lands. PostBody moves it into the page once the page is in the browser and
 * recreates its scripts, so an embed's script runs exactly once whether the
 * Post was server-rendered, opened by a client-side visit, or previewed.
 * Any other fenced code block is left to the next fenced code renderer.
 */
final readonly class EmbedBlockRenderer implements NodeRendererInterface
{
    public const string LANGUAGE = 'embed';

    public static function isEmbedBlock(Node $node): bool
    {
        return $node instanceof FencedCode && ($node->getInfoWords()[0] ?? '') === self::LANGUAGE;
    }

    public function render(Node $node, ChildNodeRendererInterface $childRenderer): ?string
    {
        if (! $node instanceof FencedCode || ! self::isEmbedBlock($node)) {
            return null;
        }

        $html = trim($node->getLiteral());

        if ($html === '') {
            return null;
        }

        return '<div class="html-embed"><template data-html-embed>'.$html.'</template></div>';
    }
}
