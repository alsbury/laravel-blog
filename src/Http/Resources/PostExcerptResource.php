<?php

namespace Alsbury\Blog\Http\Resources;

use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Support\BlogDate;
use Alsbury\Blog\Support\ResponsiveImageRenderer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A Post as it appears on a card: the Blog index, a Tag archive, related
 * Posts, and the latest Posts on the home page.
 *
 * @mixin Post
 */
class PostExcerptResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'title' => $this->title,
            'excerpt' => $this->excerpt,
            'author' => $this->author->bylineName(),
            'publishedOn' => BlogDate::display($this->published_at),
            'readingTime' => $this->readingTimeInMinutes().' min read',
            'tag' => $this->tags->isEmpty() ? null : (new TagResource($this->tags->first()))->resolve(),
            'featured' => (bool) $this->featured,
            'featuredImage' => $this->featuredImagePayload(),
        ];
    }

    /**
     * The Featured Image for a listing card, built from the media disk URL
     * at request time. Null when the Post has none.
     *
     * @return array{url: string, srcset: string, sizes: string, alt: string|null}|null
     */
    private function featuredImagePayload(): ?array
    {
        $image = $this->featuredImage;

        if ($image === null) {
            return null;
        }

        return [
            'url' => $image->url($image->defaultWidth()),
            'srcset' => $image->srcset(),
            'sizes' => ResponsiveImageRenderer::SIZES,
            'alt' => $this->featured_image_alt,
        ];
    }
}
