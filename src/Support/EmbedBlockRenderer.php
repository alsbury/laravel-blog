<?php

namespace Alsbury\Blog\Support;

use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Renderer\ChildNodeRendererInterface;

/**
 * Renders an HTML Embed Block (a fenced code block whose language is
 * `embed:html`) as the raw HTML it holds, such as a social post, map or
 * form a provider gives as an embed code. Raw HTML anywhere else in a body
 * is still stripped.
 *
 * The HTML is wrapped in a template element so nothing in it runs where it
 * lands. PostBody moves it into the page once the page is in the browser and
 * recreates its scripts, so an embed's script runs exactly once whether the
 * Post was server-rendered, opened by a client-side visit, or previewed.
 */
final readonly class EmbedBlockRenderer implements EmbedBlockHandler
{
    public const string LANGUAGE = 'embed:html';

    public const string TYPE = 'html';

    public function type(): string
    {
        return self::TYPE;
    }

    public function render(FencedCode $node, ChildNodeRendererInterface $childRenderer): ?string
    {
        $html = trim($node->getLiteral());

        if ($html === '') {
            return null;
        }

        return '<div class="html-embed"><template data-html-embed>'.$html.'</template></div>';
    }
}
