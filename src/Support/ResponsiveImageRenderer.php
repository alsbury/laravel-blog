<?php

namespace Alsbury\Blog\Support;

use Alsbury\Blog\Models\PostImage;
use InvalidArgumentException;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\CommonMark\Renderer\Inline\ImageRenderer;
use League\CommonMark\Node\Inline\Newline;
use League\CommonMark\Node\Node;
use League\CommonMark\Node\NodeIterator;
use League\CommonMark\Node\StringContainerInterface;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;
use League\CommonMark\Util\HtmlElement;
use League\Config\ConfigurationAwareInterface;
use League\Config\ConfigurationInterface;

/**
 * Renders a Markdown image that points at an uploaded Post image as a
 * responsive <img>. Any other image falls back to CommonMark's renderer.
 */
final class ResponsiveImageRenderer implements ConfigurationAwareInterface, NodeRendererInterface
{
    public const string SIZES = '(min-width: 768px) 42rem, 100vw';

    private readonly ImageRenderer $fallback;

    /** @var array<string, PostImage> */
    private array $images = [];

    public function __construct()
    {
        $this->fallback = new ImageRenderer;
    }

    /**
     * @param  array<string, PostImage>  $imagesByUuid
     */
    public function useImages(array $imagesByUuid): void
    {
        $this->images = $imagesByUuid;
    }

    public function setConfiguration(ConfigurationInterface $configuration): void
    {
        $this->fallback->setConfiguration($configuration);
    }

    public function render(Node $node, ChildNodeRendererInterface $childRenderer): \Stringable
    {
        if (! $node instanceof Image) {
            throw new InvalidArgumentException('Expected an image node, got '.$node::class.'.');
        }

        $image = $this->imageAt($node->getUrl());

        if ($image === null) {
            return $this->fallback->render($node, $childRenderer);
        }

        $attributes = self::attributes($image, self::altText($node), self::SIZES);

        if (($title = $node->getTitle()) !== null) {
            $attributes['title'] = $title;
        }

        return new HtmlElement('img', $attributes, '', true);
    }

    /**
     * The uploaded image a URL points at, among the images in use.
     */
    public function imageAt(string $url): ?PostImage
    {
        $uuid = PostImage::uuidFromUrl($url);

        return $uuid === null ? null : ($this->images[$uuid] ?? null);
    }

    /**
     * The attributes of a responsive <img> for an uploaded image.
     *
     * @return array<string, string>
     */
    public static function attributes(PostImage $image, string $alt, string $sizes): array
    {
        return [
            'src' => $image->url($image->defaultWidth()),
            'srcset' => $image->srcset(),
            'sizes' => $sizes,
            'width' => (string) $image->width,
            'height' => (string) $image->height,
            'alt' => $alt,
            'loading' => 'lazy',
            'decoding' => 'async',
        ];
    }

    public static function altText(Image $node): string
    {
        $alt = '';

        foreach (new NodeIterator($node) as $child) {
            if ($child instanceof StringContainerInterface) {
                $alt .= $child->getLiteral();
            } elseif ($child instanceof Newline) {
                $alt .= "\n";
            }
        }

        return $alt;
    }
}
