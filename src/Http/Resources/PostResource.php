<?php

namespace Alsbury\Blog\Http\Resources;

use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Support\BlogDate;
use Alsbury\Blog\Support\ResponsiveImageRenderer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A Post as its public page shows it.
 *
 * @mixin Post
 */
class PostResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...(new PostExcerptResource($this->resource))->toArray($request),
            'lastUpdatedOn' => BlogDate::display($this->content_updated_at),
            'metaDescription' => $this->meta_description ?: $this->excerpt,
            'tags' => TagResource::collection($this->tags)->resolve(),
            'html' => $this->renderedBody(),
            'authorProfile' => $this->authorProfile(),
            'featuredImage' => $this->featuredImagePayload(),
        ];
    }

    /**
     * The Featured Image behind the public hero, built from the media disk
     * URL at request time. Null when the Post has none.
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

    /**
     * The author box and byline photo, or null until the Author has saved a
     * profile.
     *
     * @return array{name: string, jobTitle: string|null, bio: string|null, photo: array{src: string, srcset: string}|null, links: list<array{label: string, url: string}>}|null
     */
    private function authorProfile(): ?array
    {
        $author = $this->author->authorProfile;

        if ($author === null) {
            return null;
        }

        return [
            'name' => $author->display_name,
            'jobTitle' => $author->job_title,
            'bio' => $author->bio,
            'photo' => $author->photo_uuid === null ? null : [
                'src' => (string) $author->photoUrl(192),
                'srcset' => (string) $author->photoSrcset(),
            ],
            'links' => $author->links(),
        ];
    }
}
