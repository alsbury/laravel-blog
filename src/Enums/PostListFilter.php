<?php

namespace Alsbury\Blog\Enums;

use Alsbury\Blog\Models\Post;
use Illuminate\Database\Eloquent\Builder;

/**
 * A tab on the dashboard Posts list. No filter shows every Post that is not
 * deleted.
 */
enum PostListFilter: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Published = 'published';
    case Deleted = 'deleted';

    /**
     * @param  Builder<Post>  $query
     * @return Builder<Post>
     */
    public function apply(Builder $query): Builder
    {
        return match ($this) {
            self::Draft => $query->draft(),
            self::Scheduled => $query->scheduled(),
            self::Published => $query->published(),
            self::Deleted => $query->onlyTrashed(),
        };
    }
}
