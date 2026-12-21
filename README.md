# Laravel Blog

A Markdown Blog for Laravel and Inertia React sites, with a dashboard editor and MCP tools for AI agents.

It powers the blog on [alsbury.net](https://alsbury.net), the site of Alsbury, a software consulting firm, and is being extracted from that site so other sites can share it.

> **Status: early.** The Blog's domain (Posts, Tags, images, Revisions, Author Profiles and the Markdown pipeline), its routes, controllers, MCP tools and React pages live in this package. Until 1.0, minor versions may break things.

## Requirements

- PHP 8.4+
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

Publish the migrations and run them:

```bash
php artisan vendor:publish --tag=blog-migrations
php artisan migrate
```

Migrations keep the file names they ship with. Publishing skips any file your site already has, so after an upgrade the same two commands copy only the migrations that are new in that release. They reference your `users` table.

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

### Routes

Mount the routes where your site wants them. The dashboard routes go inside your own authenticated group, and `blog.routes.dashboard_name_prefix` must match that group's name prefix:

```php
use Alsbury\Blog\Blog;

Blog::publicRoutes(prefix: 'blog'); // blog.index, blog.tag, blog.show

Route::middleware(['auth', 'verified'])->prefix('admin')->name('admin.')->group(function () {
    Blog::dashboardRoutes(); // admin.posts.*, admin.tags.*, admin.images.*
});
```

`blog.author_url` sets the Author's link in Post structured data, for example `/about`.

### MCP tools

With [`laravel/mcp`](https://github.com/laravel/mcp) installed, the package tags a `BlogMcpSection` as `mcp.sections`. It holds the Blog's 19 tools, the `post-template` resource and the Blog's part of the server instructions. An MCP server of your own can build itself from every tagged section:

```php
protected function boot(): void
{
    $sections = iterator_to_array(app()->tagged('mcp.sections'), false);

    $this->instructions = implode("\n\n", array_map(fn ($section) => $section->instructions(), $sections));
    $this->tools = array_merge(...array_map(fn ($section) => $section->tools(), $sections));
    $this->resources = array_merge(...array_map(fn ($section) => $section->resources(), $sections));
}
```

A site without an MCP server can mount the ready-made one, behind its own auth:

```php
Mcp::web('/mcp', \Alsbury\Blog\Mcp\BlogServer::class)->middleware('auth:api');
```

Set `blog.mcp.server_label` to name the server and add " Server: {label}." to every tool description, so an Agent connected to several sites can tell them apart.

Every write tool reports what it did, or why it was refused, to a `ToolCallRecorder`. The default records nothing; bind your own to keep an activity log.

### React pages

The package ships its pages and editor as TypeScript source; your site's Vite build compiles them. The pages use your shadcn components from `@/components/ui` (button, input, dialog, label, spinner, badge, textarea, skeleton, dropdown-menu, card) and `cn` from `@/lib/utils`.

Point Vite, TypeScript and Tailwind at the package:

```ts
// vite.config.ts
resolve: {
    alias: {
        '@alsbury/blog': fileURLToPath(new URL('./vendor/alsbury/laravel-blog/resources/js', import.meta.url)),
    },
},
```

```jsonc
// tsconfig.json
"paths": { "@alsbury/blog/*": ["./vendor/alsbury/laravel-blog/resources/js/*"] },
"include": ["vendor/alsbury/laravel-blog/resources/js/**/*.ts", "vendor/alsbury/laravel-blog/resources/js/**/*.tsx"]
```

```css
/* resources/css/app.css */
@source '../../vendor/alsbury/laravel-blog/resources/js';
```

The controllers render `blog::` pages, such as `blog::site/show`. Resolve them in `app.tsx`, and give the public pages your layout and the dashboard pages your dashboard layout:

```tsx
import { findBlogPage } from '@alsbury/blog/resolve';
import { BlogSlotsProvider } from '@alsbury/blog/slots';

createInertiaApp({
    resolve: async (name) => {
        const page =
            findBlogPage(name, import.meta.glob('@alsbury/blog/pages/**/*.tsx'), import.meta.glob('./vendor/blog/pages/**/*.tsx')) ??
            import.meta.glob('./pages/**/*.tsx')[`./pages/${name}.tsx`];

        return (await page()).default;
    },
    layout: (name) => (name.startsWith('blog::site/') ? SiteLayout : AppLayout),
    withApp: (app) => <BlogSlotsProvider slots={mySlots}>{app}</BlogSlotsProvider>,
});
```

In your root Blade view, preload the page with `Blog::pageEntry()`:

```blade
@vite(['resources/js/app.tsx', \Alsbury\Blog\Blog::pageEntry($page['component'])])
```

Slots are the parts of the public pages that belong to your site. Each has a plain default:

- `Head`: the title and meta tags, for the index (with its Tag, if any) or a Post.
- `IndexHero`: the heading above the list of Posts.
- `PostFooter`: shown after the list and after each Post, such as a call to action.

The pages build URLs from `blogRoutes`, which the server shares on Blog pages, so they don't need your site's Wayfinder routes. Set `blog.routes.dashboard_home` to the name of your dashboard's home route to start the dashboard breadcrumbs with it.

Import the Blog's styles (Post bodies, Video, Embed and Gallery Blocks) after Tailwind and the typography plugin. They use your shadcn tokens, plus `--color-slate-deep` and `--color-brand` when you define them:

```css
@import '../../vendor/alsbury/laravel-blog/resources/css/blog.css';
```

### Overriding a page or component

Add the package's Vite plugin before the others, so every `@alsbury/blog/...` import checks your site first:

```ts
import { blogOverrides } from './vendor/alsbury/laravel-blog/resources/vite/overrides';

plugins: [blogOverrides(), /* ... */],
```

Then copy the files you want to change into `resources/js/vendor/blog/` and edit them there:

```bash
php artisan blog:publish components/PostBody.tsx
php artisan blog:publish --pages        # or --components
```

Delete a copy to go back to the package's file. A copy stops getting package fixes, so after upgrading run `php artisan blog:overrides`: it lists your copies and flags any whose package original has changed since you published it. Prefer slots for small changes.

### Author profile

Register the routes inside your authenticated settings group, and pass the form's props to your profile settings page:

```php
Blog::authorProfileRoutes();

'authorProfile' => $user->can('create', Post::class) ? Blog::authorProfileForm($user) : null,
```

```tsx
import AuthorProfileForm from '@alsbury/blog/components/author-profile-form';

{authorProfile && <AuthorProfileForm {...authorProfile} />}
```

### Replacing a default

Bind your own implementation in one of your service providers:

```php
$this->app->singleton(BlogVisibility::class, MySiteBlogVisibility::class);
```

## Roadmap

1. Contracts (0.1)
2. Models, actions, policies and the Markdown pipeline (0.2)
3. Public and dashboard routes, mounted where your site wants them (0.3)
4. MCP tools, as a section your MCP server includes (0.4)
5. React pages and editor, with layout slots (0.5); per-file overrides, Blog CSS and the Author profile form (0.6)
6. A Testbench suite that runs without a host site, and migrations that publish without duplicating (0.7)
7. Developed in this repository; alsbury.net installs it from Packagist

## Testing

The package has its own Pest suite. It boots a bare Laravel app through Orchestra Testbench, with a minimal workbench User that implements `BlogAuthor`, so it runs without any host site:

```bash
composer install
composer test
```

## Contributing

This package is built for alsbury.net and shared as-is. Issues and pull requests are welcome, but there is no promise of support.

## Security

Please report security problems privately through [GitHub's security advisories](https://github.com/alsbury/laravel-blog/security/advisories/new) instead of opening an issue.

## About Alsbury

This package is built and maintained by [Alsbury, a software consulting firm](https://alsbury.net) that builds practical software for established businesses. Alsbury helps companies modernize aging systems, remove manual work, and put Laravel, AI agents and other technology to work, so their teams can get on with the job.

If your team needs a custom Laravel application, an MCP integration like the one in this package, or help modernizing a legacy system, [schedule a consultation at alsbury.net](https://alsbury.net/schedule).

## License

MIT. See [LICENSE](LICENSE).
