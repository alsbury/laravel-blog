<?php

namespace Alsbury\Blog\Http\Resources;

use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Support\BlogDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A row in the dashboard Posts list.
 *
 * @mixin Post
 */
class DashboardPostResource extends JsonResource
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
            'status' => $this->status->value,
            'publishedOn' => BlogDate::display($this->published_at),
            'lastUpdatedOn' => BlogDate::display($this->content_updated_at),
            'isDeleted' => $this->trashed(),
            'tags' => $this->tags->pluck('name')->all(),
        ];
    }
}
