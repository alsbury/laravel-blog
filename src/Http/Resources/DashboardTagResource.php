<?php

namespace Alsbury\Blog\Http\Resources;

use Alsbury\Blog\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A row in the dashboard Tags list. Expects `posts_count` to be loaded.
 *
 * @mixin Tag
 */
class DashboardTagResource extends JsonResource
{
    /**
     * @return array{id: int, name: string, slug: string, postsCount: int, isDeleted: bool}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'postsCount' => (int) $this->getAttribute('posts_count'),
            'isDeleted' => $this->trashed(),
        ];
    }
}
