<?php

namespace Alsbury\Blog\Support;

use Alsbury\Blog\Blog;
use Alsbury\Blog\Contracts\BlogAuthor;
use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Models\PostImage;
use Carbon\CarbonInterface;

/**
 * The search and social metadata a Published Post emits: canonical URL,
 * description, robots, Open Graph, X card, and BlogPosting JSON-LD.
 */
final class PostSeo
{
    private const int SOCIAL_IMAGE_WIDTH = 1200;

    private const int DEFAULT_SOCIAL_IMAGE_HEIGHT = 630;

    /**
     * @return array{canonical: string, description: string|null, robots: string, openGraph: array<string, mixed>, twitter: array<string, string>, jsonLd: string}
     */
    public static function for(Post $post): array
    {
        $canonical = $post->canonical_url ?: Blog::siteUrl(route('blog.show', $post->slug, false));
        $description = $post->meta_description ?: $post->excerpt;
        $published = self::moment($post->published_at);
        $modified = self::moment($post->content_updated_at ?? $post->published_at);
        $image = self::socialImage($post);

        $twitter = ['card' => 'summary_large_image'];

        if (filled($site = config('blog.twitter_site'))) {
            $twitter['site'] = (string) $site;
        }

        $openGraph = [
            'type' => 'article',
            'title' => $post->title,
            'description' => $description,
            'url' => $canonical,
            'siteName' => (string) config('app.name'),
            'locale' => 'en_US',
            'publishedTime' => $published,
            'modifiedTime' => $modified,
            'tags' => $post->tags->pluck('name')->all(),
            'image' => $image,
        ];

        return [
            'canonical' => $canonical,
            'description' => $description,
            'robots' => 'max-image-preview:large',
            'openGraph' => $openGraph,
            'twitter' => $twitter,
            'jsonLd' => self::jsonLd($post, $openGraph),
        ];
    }

    /**
     * @return array{url: string, width: int, height: int, alt: string|null, type: string}|null
     */
    private static function socialImage(Post $post): ?array
    {
        return self::uploadedImage($post->socialImage, $post->social_image_alt)
            ?? self::uploadedImage($post->featuredImage, $post->featured_image_alt)
            ?? self::defaultSocialImage();
    }

    /**
     * A stored image at the social width, or null when the Post has none.
     *
     * @return array{url: string, width: int, height: int, alt: string|null, type: string}|null
     */
    private static function uploadedImage(?PostImage $image, ?string $alt): ?array
    {
        if ($image === null) {
            return null;
        }

        $width = in_array(self::SOCIAL_IMAGE_WIDTH, $image->widths, true) ? self::SOCIAL_IMAGE_WIDTH : $image->width;

        return [
            'url' => $image->url($width),
            'width' => $width,
            'height' => (int) round($image->height * $width / max(1, $image->width)),
            'alt' => $alt,
            'type' => $image->mime_type,
        ];
    }

    /**
     * The configured branded fallback for Posts with neither a Social Image
     * nor a Featured Image.
     *
     * @return array{url: string, width: int, height: int, alt: string|null, type: string}|null
     */
    private static function defaultSocialImage(): ?array
    {
        $path = (string) config('blog.default_social_image');

        if (blank($path)) {
            return null;
        }

        /** @var array<string, string> $types */
        $types = config('blog.media.types');

        return [
            'url' => Blog::siteUrl($path),
            'width' => self::SOCIAL_IMAGE_WIDTH,
            'height' => self::DEFAULT_SOCIAL_IMAGE_HEIGHT,
            'alt' => (string) config('app.name'),
            'type' => array_search(strtolower(pathinfo($path, PATHINFO_EXTENSION)), $types, true) ?: 'image/png',
        ];
    }

    /**
     * BlogPosting structured data, built from the same values as the Open
     * Graph tags so the two never disagree.
     *
     * @param  array{url: string, description: string|null, publishedTime: string|null, modifiedTime: string|null, image: array{url: string}|null}  $openGraph
     */
    private static function jsonLd(Post $post, array $openGraph): string
    {
        $data = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $post->title,
            'description' => $openGraph['description'],
            'image' => $openGraph['image'] === null ? null : [$openGraph['image']['url']],
            'mainEntityOfPage' => $openGraph['url'],
            'datePublished' => $openGraph['publishedTime'],
            'dateModified' => $openGraph['modifiedTime'],
            'author' => [self::person($post->author)],
        ], fn (mixed $value): bool => $value !== null);

        return (string) json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR);
    }

    /**
     * The Author as a schema.org Person, filled from their Author profile
     * when they have one.
     *
     * @return array<string, mixed>
     */
    private static function person(BlogAuthor $user): array
    {
        $author = $user->authorProfile;
        $links = $author === null ? [] : array_column($author->links(), 'url');
        $authorUrl = config('blog.author_url');

        return array_filter([
            '@type' => 'Person',
            'name' => $user->bylineName(),
            'url' => is_string($authorUrl) && $authorUrl !== '' ? Blog::siteUrl($authorUrl) : null,
            'jobTitle' => $author?->job_title,
            'description' => $author?->bio,
            'image' => $author?->photoUrl(384),
            'sameAs' => $links === [] ? null : $links,
        ], fn (mixed $value): bool => $value !== null);
    }

    public static function moment(?CarbonInterface $moment): ?string
    {
        return BlogDate::local($moment)?->toIso8601String();
    }
}
