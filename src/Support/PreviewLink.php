<?php

namespace Alsbury\Blog\Support;

use Alsbury\Blog\Enums\PostStatus;
use Alsbury\Blog\Models\Post;

/**
 * The link that shows a Draft or Scheduled Post to anyone who has it. The
 * token is an HMAC of the Post id under the app key, so it needs no column,
 * lasts as long as the Post, and survives Slug changes.
 */
final class PreviewLink
{
    private const int TOKEN_LENGTH = 32;

    public static function for(Post $post): string
    {
        return route('blog.show', ['slug' => $post->slug, 'preview' => self::token($post)]);
    }

    /**
     * The Preview Link while the Post has one worth sharing: a Draft or
     * Scheduled Post that isn't deleted. A Published Post's shows only its
     * public page, and a deleted Post's shows nothing.
     */
    public static function shareableFor(Post $post): ?string
    {
        return $post->trashed() || $post->status === PostStatus::Published ? null : self::for($post);
    }

    public static function token(Post $post): string
    {
        return substr(hash_hmac('sha256', 'post-preview:'.$post->id, (string) config('app.key')), 0, self::TOKEN_LENGTH);
    }

    public static function opens(Post $post, mixed $token): bool
    {
        return is_string($token) && hash_equals(self::token($post), $token);
    }
}
