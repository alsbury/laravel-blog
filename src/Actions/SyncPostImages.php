<?php

namespace Alsbury\Blog\Actions;

use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Models\PostImage;
use Alsbury\Blog\Support\PostMarkdownRenderer;
use Illuminate\Database\Eloquent\Builder;

/**
 * Claim a saved Post's images: its Featured Image, its Social Image, and
 * the uploads its body refers to. A claimed image is never released, so an
 * image any Revision uses lives as long as the Post.
 */
class SyncPostImages
{
    public function __construct(private PostMarkdownRenderer $renderer) {}

    public function handle(Post $post): void
    {
        foreach ([$post->featured_image_id, $post->social_image_id] as $imageId) {
            if ($imageId !== null) {
                PostImage::whereKey($imageId)->update(['post_id' => $post->id]);
            }
        }

        PostImage::query()
            ->whereIn('uuid', $this->renderer->imageUuids($post->body))
            ->where(fn (Builder $query) => $query->whereNull('post_id')->orWhere('post_id', $post->id))
            ->update(['post_id' => $post->id]);
    }
}
