<?php

namespace Alsbury\Blog\Support;

use InvalidArgumentException;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;
use League\CommonMark\Util\HtmlElement;
use League\CommonMark\Util\Xml;

/**
 * Renders a Gallery Block (a fenced code block whose language is `gallery`)
 * as a figure of responsive images in its layout. Any other fenced code
 * block, or a Gallery Block whose settings are invalid, is left to the next
 * fenced code renderer, so it shows as code.
 */
final readonly class GalleryBlockRenderer implements NodeRendererInterface
{
    /**
     * The width of the Post's reading column, in rem.
     */
    private const float COLUMN_REM = 42;

    public function __construct(private ResponsiveImageRenderer $images) {}

    public static function isGalleryBlock(Node $node): bool
    {
        return $node instanceof FencedCode && ($node->getInfoWords()[0] ?? '') === GalleryBlock::LANGUAGE;
    }

    public function render(Node $node, ChildNodeRendererInterface $childRenderer): ?\Stringable
    {
        if (! $node instanceof FencedCode || ! self::isGalleryBlock($node)) {
            return null;
        }

        try {
            $gallery = GalleryBlock::fromBlock($node->getLiteral());
        } catch (InvalidArgumentException) {
            return null;
        }

        $items = [];
        $sizes = $this->sizes($gallery);

        foreach ($gallery->images as $entry) {
            $image = $this->images->imageAt($entry['url']);

            if ($image === null) {
                continue;
            }

            $contents = [new HtmlElement('img', ResponsiveImageRenderer::attributes($image, $entry['alt'], $sizes), '', true)];

            if ($entry['caption'] !== null) {
                $contents[] = new HtmlElement('figcaption', [], Xml::escape($entry['caption']));
            }

            $aspect = $image->height > 0 ? round($image->width / $image->height, 4) : 1;
            $items[] = new HtmlElement('figure', ['class' => 'post-gallery-item', 'style' => "--gallery-aspect: {$aspect}"], $contents);
        }

        $isCarousel = $gallery->layout === 'carousel';
        $label = $gallery->caption ?? 'Photo gallery';

        $track = new HtmlElement('div', array_filter([
            'class' => 'post-gallery-items',
            'role' => $isCarousel ? 'group' : null,
            'aria-roledescription' => $isCarousel ? 'carousel' : null,
            'aria-label' => $isCarousel ? $label : null,
            'tabindex' => $isCarousel ? '0' : null,
        ], fn (?string $value): bool => $value !== null), $items);

        $contents = [$track];

        if ($isCarousel && count($items) > 1) {
            $contents[] = new HtmlElement('div', ['class' => 'post-gallery-controls'], [
                new HtmlElement('button', ['type' => 'button', 'data-gallery-scroll' => '-1', 'aria-label' => 'Previous photo'], '&larr;'),
                new HtmlElement('button', ['type' => 'button', 'data-gallery-scroll' => '1', 'aria-label' => 'Next photo'], '&rarr;'),
            ]);
        }

        if ($gallery->caption !== null) {
            $contents[] = new HtmlElement('figcaption', ['class' => 'post-gallery-caption'], Xml::escape($gallery->caption));
        }

        return new HtmlElement('figure', [
            'class' => "post-gallery post-gallery-{$gallery->layout}",
            'style' => "--gallery-columns: {$gallery->columns}",
        ], $contents);
    }

    /**
     * How wide each image shows, so the browser picks a fitting width.
     */
    private function sizes(GalleryBlock $gallery): string
    {
        return match ($gallery->layout) {
            'side-by-side' => '(min-width: 768px) '.round(self::COLUMN_REM / max(1, count($gallery->images)), 2).'rem, 100vw',
            'grid', 'masonry' => '(min-width: 768px) '.round(self::COLUMN_REM / $gallery->columns, 2).'rem, 50vw',
            default => ResponsiveImageRenderer::SIZES,
        };
    }
}
