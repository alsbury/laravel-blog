<?php

namespace Alsbury\Blog\Http\Resources;

use Alsbury\Blog\Http\Requests\SavePostRequest;
use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Support\BlogDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A Post in the shape the editor's form fields use.
 *
 * @mixin Post
 */
class EditablePostResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'excerpt' => $this->excerpt,
            'body' => $this->body,
            'meta_description' => $this->meta_description,
            'canonical_url' => $this->canonical_url,
            'featured' => (bool) $this->featured,
            'featured_image_id' => $this->featured_image_id,
            'featured_image_alt' => $this->featured_image_alt,
            'featured_image_url' => $this->featuredImage?->url($this->featuredImage->defaultWidth()),
            'social_image_id' => $this->social_image_id,
            'social_image_alt' => $this->social_image_alt,
            'social_image_url' => $this->socialImage?->url($this->socialImage->defaultWidth()),
            'published_at' => BlogDate::local($this->published_at)?->format(SavePostRequest::EDITOR_DATE_FORMAT),
            'status' => $this->status->value,
            'tags' => $this->tags->pluck('name')->all(),
        ];
    }
}
