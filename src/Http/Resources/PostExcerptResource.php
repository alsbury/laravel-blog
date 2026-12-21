<?php

namespace Alsbury\Blog\Http\Resources;

use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Support\BlogDate;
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
        ];
    }
}
