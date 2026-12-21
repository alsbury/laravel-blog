<?php

namespace Alsbury\Blog\Policies;

use Alsbury\Blog\Contracts\BlogAuthor;
use Alsbury\Blog\Contracts\BlogAuthorizer;
use Alsbury\Blog\Enums\BlogAbility;
use Alsbury\Blog\Enums\PostStatus;
use Alsbury\Blog\Models\Post;

/**
 * Post abilities, each granted by one Blog Ability that the host maps to a
 * permission. Any Author holding it may act on any Post, whoever wrote it.
 */
class PostPolicy
{
    public function __construct(private BlogAuthorizer $authorizer) {}

    public function viewAny(BlogAuthor $user): bool
    {
        return $this->authorizer->allows($user, BlogAbility::WritePosts);
    }

    public function view(BlogAuthor $user, Post $post): bool
    {
        return $this->authorizer->allows($user, BlogAbility::WritePosts);
    }

    public function create(BlogAuthor $user): bool
    {
        return $this->authorizer->allows($user, BlogAbility::WritePosts);
    }

    public function update(BlogAuthor $user, Post $post): bool
    {
        return $this->authorizer->allows($user, BlogAbility::WritePosts);
    }

    /**
     * Publishing, scheduling, or unpublishing Posts. Callers also require it
     * before changing a Post that is Scheduled or Published.
     */
    public function publish(BlogAuthor $user): bool
    {
        return $this->authorizer->allows($user, BlogAbility::PublishPosts);
    }

    /**
     * Restoring one of the Post's Revisions: update, plus publish when the
     * Post is Scheduled or Published.
     */
    public function restoreRevision(BlogAuthor $user, Post $post): bool
    {
        return $this->update($user, $post)
            && ($post->status === PostStatus::Draft || $this->publish($user));
    }

    /**
     * Without a Post, whether the User may delete Posts at all.
     */
    public function delete(BlogAuthor $user, ?Post $post = null): bool
    {
        return $this->authorizer->allows($user, BlogAbility::DeletePosts);
    }

    /**
     * Without a Post, whether the User may restore Posts at all.
     */
    public function restore(BlogAuthor $user, ?Post $post = null): bool
    {
        return $this->authorizer->allows($user, BlogAbility::DeletePosts);
    }

    public function forceDelete(BlogAuthor $user, Post $post): bool
    {
        return $this->authorizer->allows($user, BlogAbility::ForceDeletePosts);
    }

    /**
     * Viewing a Draft or Scheduled Post at its public URL.
     */
    public function preview(BlogAuthor $user): bool
    {
        return $this->authorizer->allows($user, BlogAbility::PreviewPosts);
    }
}
