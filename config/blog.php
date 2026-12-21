<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Author Model
    |--------------------------------------------------------------------------
    |
    | The host's user model. It must implement
    | Alsbury\Blog\Contracts\BlogAuthor.
    |
    */

    'user_model' => 'App\\Models\\User',

    /*
    |--------------------------------------------------------------------------
    | Public Blog
    |--------------------------------------------------------------------------
    |
    | Whether the public Blog is switched on. While it is off, only users who
    | may preview Posts see it. Hosts can bind their own BlogVisibility.
    |
    */

    'public' => filter_var(env('BLOG_PUBLIC', false), FILTER_VALIDATE_BOOLEAN),

    /*
    |--------------------------------------------------------------------------
    | Permissions
    |--------------------------------------------------------------------------
    |
    | The host permission name behind each Blog Ability, checked with can().
    | An Ability left out is denied to everyone.
    |
    */

    'permissions' => [
        'write_posts' => 'write posts',
        'publish_posts' => 'publish posts',
        'delete_posts' => 'delete posts',
        'force_delete_posts' => 'force delete posts',
        'preview_posts' => 'write posts',
        'manage_tags' => 'manage tags',
    ],

];
