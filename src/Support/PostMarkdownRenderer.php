<?php

namespace Alsbury\Blog\Support;

use Alsbury\Blog\Models\PostImage;
use InvalidArgumentException;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\CommonMark\Node\Block\HtmlBlock;
use League\CommonMark\Extension\CommonMark\Node\Inline\HtmlInline;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\ExternalLink\ExternalLinkExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Node\Block\Document;
use League\CommonMark\Parser\MarkdownParser;
use League\CommonMark\Renderer\HtmlRenderer;

/**
 * The only place a Post's Markdown becomes HTML: the public Post, the editor
 * preview, and publish validation all go through here.
 */
class PostMarkdownRenderer
{
    /**
     * An image marker: an HTML comment an Agent leaves where an image belongs.
     */
    private const string IMAGE_MARKER_PATTERN = '/<!--\s*image:\s*(.*?)\s*;\s*alt:\s*(.*?)\s*-->/s';

    private ?MarkdownConverter $converter = null;

    private ?ResponsiveImageRenderer $imageRenderer = null;

    public function render(string $markdown): string
    {
        $document = $this->parse($markdown);

        $this->imageRenderer()->useImages(
            PostImage::query()->whereIn('uuid', $this->imageUuidsIn($document))->get()->keyBy('uuid')->all(),
        );

        return trim((string) (new HtmlRenderer($this->converter()->getEnvironment()))->renderDocument($document));
    }

    /**
     * The uploaded Post images a body refers to.
     *
     * @return list<string>
     */
    public function imageUuids(string $markdown): array
    {
        return $this->imageUuidsIn($this->parse($markdown));
    }

    /**
     * The image URLs in a body, in order, that are not uploads to the Blog:
     * any whose path names no existing image record, whatever its host.
     *
     * @return list<string>
     */
    public function imageUrlsNotUploaded(string $markdown): array
    {
        $urls = array_column($this->allImagesIn($this->parse($markdown)), 'url');
        $uuids = array_filter(array_map(PostImage::uuidFromUrl(...), $urls));
        $uploaded = $uuids === [] ? [] : PostImage::query()->whereIn('uuid', $uuids)->pluck('uuid')->all();

        return array_values(array_unique(array_filter(
            $urls,
            fn (string $url): bool => ! in_array(PostImage::uuidFromUrl($url), $uploaded, true),
        )));
    }

    /**
     * How many images in a body have empty alt text.
     */
    public function countImagesMissingAlt(string $markdown): int
    {
        return count(array_filter(
            $this->allImagesIn($this->parse($markdown)),
            fn (array $image): bool => trim($image['alt']) === '',
        ));
    }

    /**
     * The images in a body, in order, with their alt text: Inline Images and
     * the images of every Gallery Block.
     *
     * @return list<array{url: string, alt: string}>
     */
    public function inlineImages(string $markdown): array
    {
        return $this->allImagesIn($this->parse($markdown));
    }

    /**
     * The image markers in a body, in order. Readers never see them, since
     * raw HTML is stripped on render.
     *
     * @return list<array{description: string, alt: string}>
     */
    public function imageMarkers(string $markdown): array
    {
        $markers = [];

        foreach ($this->parse($markdown)->iterator() as $node) {
            if (! $node instanceof HtmlBlock && ! $node instanceof HtmlInline) {
                continue;
            }

            preg_match_all(self::IMAGE_MARKER_PATTERN, $node->getLiteral(), $matches, PREG_SET_ORDER);

            foreach ($matches as $match) {
                $markers[] = ['description' => $match[1], 'alt' => $match[2]];
            }
        }

        return $markers;
    }

    /**
     * What is wrong with each invalid Video Block in a body, in order. An
     * invalid block would show as plain code, so saving one is refused.
     *
     * @return list<string>
     */
    public function videoBlockProblems(string $markdown): array
    {
        $problems = [];
        $number = 0;

        foreach ($this->parse($markdown)->iterator() as $node) {
            if (! $node instanceof FencedCode || ! VideoBlockRenderer::isVideoBlock($node)) {
                continue;
            }

            $number++;

            try {
                VideoEmbed::fromBlock($node->getLiteral());
            } catch (InvalidArgumentException $exception) {
                $problems[] = "Video block {$number}: {$exception->getMessage()}";
            }
        }

        return $problems;
    }

    /**
     * What is wrong with each invalid Gallery Block in a body, in order. An
     * invalid block would show as plain code, so saving one is refused.
     *
     * @return list<string>
     */
    public function galleryBlockProblems(string $markdown): array
    {
        $problems = [];
        $number = 0;

        foreach ($this->parse($markdown)->iterator() as $node) {
            if (! $node instanceof FencedCode || ! GalleryBlockRenderer::isGalleryBlock($node)) {
                continue;
            }

            $number++;

            try {
                GalleryBlock::fromBlock($node->getLiteral());
            } catch (InvalidArgumentException $exception) {
                $problems[] = "Gallery block {$number}: {$exception->getMessage()}";
            }
        }

        return $problems;
    }

    /**
     * What is wrong with each invalid Image Block in a body, in order. An
     * invalid block would show as plain code, so saving one is refused.
     *
     * @return list<string>
     */
    public function imageBlockProblems(string $markdown): array
    {
        $problems = [];
        $number = 0;

        foreach ($this->parse($markdown)->iterator() as $node) {
            if (! $node instanceof FencedCode || ! FencedBlockDispatcher::isEmbed($node, ImageBlock::TYPE)) {
                continue;
            }

            $number++;

            try {
                ImageBlock::fromBlock($node->getLiteral());
            } catch (InvalidArgumentException $exception) {
                $problems[] = "Image block {$number}: {$exception->getMessage()}";
            }
        }

        return $problems;
    }

    /**
     * What is wrong with each empty HTML Embed Block in a body, in order. An
     * empty block would show as plain code, so saving one is refused.
     *
     * @return list<string>
     */
    public function htmlEmbedProblems(string $markdown): array
    {
        $problems = [];
        $number = 0;

        foreach ($this->parse($markdown)->iterator() as $node) {
            if (! $node instanceof FencedCode || ! FencedBlockDispatcher::isEmbed($node, EmbedBlockRenderer::TYPE)) {
                continue;
            }

            $number++;

            if (trim($node->getLiteral()) === '') {
                $problems[] = "HTML embed {$number}: it needs the embed HTML.";
            }
        }

        return $problems;
    }

    public function parse(string $markdown): Document
    {
        return (new MarkdownParser($this->converter()->getEnvironment()))->parse($markdown);
    }

    private function converter(): MarkdownConverter
    {
        if ($this->converter !== null) {
            return $this->converter;
        }

        $environment = new Environment($this->options());
        $environment->addExtension(new CommonMarkCoreExtension);
        $environment->addExtension(new GithubFlavoredMarkdownExtension);
        $environment->addExtension(new HeadingPermalinkExtension);
        $environment->addExtension(new ExternalLinkExtension);
        $environment->addRenderer(Image::class, $this->imageRenderer(), 10);
        $environment->addRenderer(FencedCode::class, $this->fencedBlocks(), 10);

        return $this->converter = new MarkdownConverter($environment);
    }

    private function imageRenderer(): ResponsiveImageRenderer
    {
        return $this->imageRenderer ??= new ResponsiveImageRenderer;
    }

    private function fencedBlocks(): FencedBlockDispatcher
    {
        $images = $this->imageRenderer();

        return new FencedBlockDispatcher([
            EmbedBlockRenderer::TYPE => new EmbedBlockRenderer,
            'video' => new VideoBlockRenderer,
            ImageBlock::TYPE => new ImageBlockRenderer($images),
            'gallery' => new GalleryBlockRenderer($images),
        ]);
    }

    /**
     * Every image in a body, in order, with its alt text: Inline Images,
     * Image Blocks, and the images Gallery Blocks name.
     *
     * @return list<array{url: string, alt: string}>
     */
    private function allImagesIn(Document $document): array
    {
        $images = [];

        foreach ($document->iterator() as $node) {
            if ($node instanceof Image) {
                $images[] = ['url' => $node->getUrl(), 'alt' => ResponsiveImageRenderer::altText($node)];
            } elseif ($node instanceof FencedCode && GalleryBlockRenderer::isGalleryBlock($node)) {
                array_push($images, ...GalleryBlock::imagesIn($node->getLiteral()));
            } elseif ($node instanceof FencedCode && FencedBlockDispatcher::isEmbed($node, ImageBlock::TYPE)) {
                $image = ImageBlock::imageIn($node->getLiteral());

                if ($image !== null) {
                    $images[] = $image;
                }
            }
        }

        return $images;
    }

    /**
     * @return list<string>
     */
    private function imageUuidsIn(Document $document): array
    {
        return array_values(array_unique(array_filter(array_map(
            fn (array $image): ?string => PostImage::uuidFromUrl($image['url']),
            $this->allImagesIn($document),
        ))));
    }

    /**
     * @return array<string, mixed>
     */
    private function options(): array
    {
        return [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 100,
            'max_delimiters_per_line' => 1000,
            'heading_permalink' => [
                'apply_id_to_heading' => true,
                'id_prefix' => '',
                'fragment_prefix' => '',
                'insert' => 'none',
                'min_heading_level' => 2,
                'max_heading_level' => 4,
            ],
            'external_link' => [
                'internal_hosts' => $this->internalHosts(),
                'open_in_new_window' => true,
                'nofollow' => '',
                'noopener' => 'external',
                'noreferrer' => 'external',
            ],
        ];
    }

    /**
     * @return list<string>
     */
    private function internalHosts(): array
    {
        $host = (string) parse_url((string) config('app.url'), PHP_URL_HOST);
        $bare = preg_replace('/^www\./', '', $host) ?? $host;

        return array_values(array_unique(array_filter([$bare, "www.{$bare}"])));
    }
}
