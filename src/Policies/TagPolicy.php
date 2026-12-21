<?php

namespace Alsbury\Blog\Policies;

use Alsbury\Blog\Contracts\BlogAuthor;
use Alsbury\Blog\Contracts\BlogAuthorizer;
use Alsbury\Blog\Enums\BlogAbility;
use Alsbury\Blog\Models\Tag;

/**
 * Tag abilities, granted by Blog Abilities the host maps to permissions
 * Anyone who writes Posts sees the Tags; renaming, deleting and
 * restoring them is a separate Ability.
 */
class TagPolicy
{
    public function __construct(private BlogAuthorizer $authorizer) {}

    public function viewAny(BlogAuthor $user): bool
    {
        return $this->authorizer->allows($user, BlogAbility::WritePosts);
    }

    /**
     * Without a Tag, whether the User may rename Tags at all.
     */
    public function update(BlogAuthor $user, ?Tag $tag = null): bool
    {
        return $this->authorizer->allows($user, BlogAbility::ManageTags);
    }

    /**
     * Without a Tag, whether the User may delete Tags at all.
     */
    public function delete(BlogAuthor $user, ?Tag $tag = null): bool
    {
        return $this->authorizer->allows($user, BlogAbility::ManageTags);
    }

    /**
     * Without a Tag, whether the User may restore Tags at all.
     */
    public function restore(BlogAuthor $user, ?Tag $tag = null): bool
    {
        return $this->authorizer->allows($user, BlogAbility::ManageTags);
    }

    public function forceDelete(BlogAuthor $user, Tag $tag): bool
    {
        return $this->authorizer->allows($user, BlogAbility::ManageTags);
    }
}
