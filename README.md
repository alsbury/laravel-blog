# Laravel Blog

A Markdown Blog for Laravel and Inertia React sites, with a dashboard editor and MCP tools for AI agents.

It was built for [alsbury.net](https://alsbury.net), the site of Alsbury, LLC, and is being extracted from that site so other sites can share it.

> **Status: early.** Version 0.1 contains only the contracts a host site implements. The Blog itself (Posts, Tags, images, Revisions, the editor and the MCP tools) moves into this package over the next releases. Until 1.0, minor versions may break things.

## Requirements

- PHP 8.3+
- Laravel 13
- Inertia React, for the public pages and editor (in later releases)

## Installation

```bash
composer require alsbury/laravel-blog
```

The service provider is discovered automatically. To change the defaults, publish the config:

```bash
php artisan vendor:publish --tag=blog-config
```

## How it fits into a site

The Blog never imports your app's classes. Your site gives it what it needs through three contracts.

| Contract | What it answers | Default |
| --- | --- | --- |
| `Alsbury\Blog\Contracts\BlogAuthor` | Who writes Posts: byline name, Author Profile, and the agent connection a request came through | none: your user model implements it |
| `Alsbury\Blog\Contracts\BlogAuthorizer` | Whether a user holds a `BlogAbility` (write, publish, delete, force delete, preview, manage tags) | `PermissionNameAuthorizer`, which checks `$user->can()` against the names in `blog.permissions` |
| `Alsbury\Blog\Contracts\BlogVisibility` | Whether the public Blog is on, and who may see it while it's off | `ConfigBlogVisibility`, driven by `blog.public` |

### Your user model

```php
use Alsbury\Blog\Contracts\BlogAuthor;

class User extends Authenticatable implements BlogAuthor
{
    public function bylineName(): string { /* ... */ }

    public function authorProfile(): HasOne { /* ... */ }

    public function agentConnectionId(): ?string { /* ... */ }
}
```

Then set `blog.user_model` to that class.

### Permissions

Map each Blog Ability to one of your permission names. It works with [Spatie permissions](https://spatie.be/docs/laravel-permission) or with any Gate you define. An Ability left out is denied to everyone.

```php
'permissions' => [
    'write_posts' => 'write posts',
    'publish_posts' => 'publish posts',
    'delete_posts' => 'delete posts',
    'force_delete_posts' => 'force delete posts',
    'preview_posts' => 'write posts',
    'manage_tags' => 'manage tags',
],
```

### Replacing a default

Bind your own implementation in one of your service providers:

```php
$this->app->singleton(BlogVisibility::class, MySiteBlogVisibility::class);
```

## Roadmap

1. Contracts (0.1)
2. Models, actions, policies and the Markdown pipeline
3. Public and dashboard routes, mounted where your site wants them
4. MCP tools, as a section your MCP server includes
5. React pages and editor, with layout slots and per-file overrides
6. A Testbench suite that runs without a host site

## Contributing

This package is developed inside the alsbury.net codebase and mirrored here, so it is shared as-is. Issues are welcome, but there is no promise of support.

## Security

Please report security problems privately through [GitHub's security advisories](https://github.com/alsbury/laravel-blog/security/advisories/new) instead of opening an issue.

## License

MIT. See [LICENSE](LICENSE).
