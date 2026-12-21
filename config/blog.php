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
    | Routes
    |--------------------------------------------------------------------------
    |
    | The name prefix of the host group that calls Blog::dashboardRoutes(),
    | for example "admin." when the dashboard routes are named admin.posts.*,
    | and the name of the site's dashboard home, the first breadcrumb on the
    | Blog's dashboard pages. Null leaves it out.
    |
    */

    'routes' => [
        'dashboard_name_prefix' => '',
        'dashboard_home' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Author Link
    |--------------------------------------------------------------------------
    |
    | A path or URL about the people who write the Blog, used as the Author's
    | url in Post structured data. Left out when empty.
    |
    */

    'author_url' => null,

    /*
    |--------------------------------------------------------------------------
    | Display Timezone
    |--------------------------------------------------------------------------
    |
    | Published dates are stored in UTC. They are entered in the dashboard and
    | shown on the public Blog in this timezone.
    |
    */

    'timezone' => env('BLOG_TIMEZONE', 'America/Los_Angeles'),

    'per_page' => 12,

    /*
    |--------------------------------------------------------------------------
    | X (Twitter) Site Handle
    |--------------------------------------------------------------------------
    |
    | Emitted as twitter:site on Posts, for example "@example". Left out
    | when empty.
    |
    */

    'twitter_site' => env('BLOG_TWITTER_SITE'),

    /*
    |--------------------------------------------------------------------------
    | Default Social Image
    |--------------------------------------------------------------------------
    |
    | The path of a branded 1200 × 630 JPEG, PNG, or WebP in public/, used for
    | a Post's Open Graph, X card, and JSON-LD image when it has no Featured
    | Image. Defaults to the shipped images/social-default.png; left out when
    | set empty.
    |
    */

    'default_social_image' => env('BLOG_DEFAULT_SOCIAL_IMAGE', 'images/social-default.png'),

    /*
    |--------------------------------------------------------------------------
    | Post Images
    |--------------------------------------------------------------------------
    |
    | Uploads go straight from the browser to the public bucket behind the
    | media disk, then are checked and resized on the server.
    |
    */

    'media' => [
        'disk' => 'blog',
        'upload_prefix' => 'blog/uploads',
        'url_expires' => '+15 minutes',
        'max_bytes' => 20 * 1024 * 1024,
        'max_pixels' => 25_000_000,
        'widths' => [400, 800, 1200, 1600, 2400],
        'default_width' => 1200,
        'quality' => 82,
        'featured_min_width' => 1200,
        'types' => [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | MCP
    |--------------------------------------------------------------------------
    |
    | The server label is added to every Blog tool's description, so a client
    | connected to more than one server can tell them apart, and names the
    | ready-made BlogServer. Null leaves descriptions as they are.
    |
    */

    'mcp' => [
        'server_label' => null,
    ],

];
