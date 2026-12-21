<?php

namespace Alsbury\Blog\Enums;

/**
 * What a user may do on the Blog. The host maps each Ability to its own
 * permissions; see `blog.permissions`.
 */
enum BlogAbility: string
{
    case WritePosts = 'write_posts';
    case PublishPosts = 'publish_posts';
    case DeletePosts = 'delete_posts';
    case ForceDeletePosts = 'force_delete_posts';
    case PreviewPosts = 'preview_posts';
    case ManageTags = 'manage_tags';
}
