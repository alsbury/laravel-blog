<?php

namespace Alsbury\Blog\Models;

use Alsbury\Blog\Database\Factories\PostSlugRedirectFactory;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A Slug a Published Post used to have, kept so old links still reach it.
 *
 * @property int $id
 * @property string $old_slug
 * @property int $post_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Post $post
 */
#[UseFactory(PostSlugRedirectFactory::class)]
#[Fillable(['old_slug', 'post_id'])]
class PostSlugRedirect extends Model
{
    /** @use HasFactory<PostSlugRedirectFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Post, $this>
     */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }
}
