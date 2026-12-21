<?php

namespace Alsbury\Blog\Visibility;

use Alsbury\Blog\Contracts\BlogAuthorizer;
use Alsbury\Blog\Contracts\BlogVisibility;
use Alsbury\Blog\Enums\BlogAbility;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * The Blog is public when `blog.public` is true. While it is hidden, users
 * who may preview Posts still see it, so they can check the real pages
 * before launch.
 */
class ConfigBlogVisibility implements BlogVisibility
{
    public function __construct(private BlogAuthorizer $authorizer) {}

    public function isPublic(): bool
    {
        return (bool) config('blog.public');
    }

    public function isVisibleTo(?Authenticatable $user): bool
    {
        return $this->isPublic()
            || ($user !== null && $this->authorizer->allows($user, BlogAbility::PreviewPosts));
    }
}
