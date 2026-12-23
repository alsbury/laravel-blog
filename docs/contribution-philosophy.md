# Contribution philosophy

`alsbury/laravel-blog` is a reusable Blog package. Any Laravel + Inertia React site should be able to install it, keep upgrading it, and make the public pages look and behave like that site.

## Rule

Never modify core package behavior unless the change is itself a core feature the package should support for **all** consumers.

When a site needs something different, add or use an override so that site can customize without forking. Downstream sites such as `rachaelalsburyphotos` customize in the consuming app, not by changing this package's defaults for everyone.

## Why

The package should stay reusable by any site. A change that exists only to match one brand, layout, or homepage forces every other consumer to inherit that choice, or to fork.

Core features belong here: Posts, Tags, images, Revisions, publishing, the editor, MCP tools, and the data those pages need. Presentation, copy, and site-specific wiring belong in the host.

## Brand-agnostic package

The package must remain brand-agnostic:

- No Alsbury branding
- No Rachael Alsbury Photos styles, fonts, colors, or copy
- No site-specific hardcoding (homepage teasers, booking CTAs, named Posts, one site's routes)

The shipped pages and CSS should stay plain and token-based. A host supplies its layout, slots, and published overrides.

If a request is "make the listing cards look like this photography site," that work belongs in the site's published frontend, not in the package pages.

## When a core change is allowed

Change the package itself when every consumer should get the new behavior, for example:

- A `featured` flag on Posts, plus `Post::latestFeatured()`, so any site can query the latest featured Post
- A new field on a resource that every listing or editor needs
- A bug fix, security fix, or accessibility fix in shared Blog behavior

Do not change the package to:

- Restyle cards, heroes, or typography for one site
- Hide author, date, or reading time because one site's design omits them
- Point the homepage at one hardcoded Post
- Bake in one site's parallax, palette, or photography-specific layout

Those are host customizations.

## Override patterns

Prefer the smallest override that lets the site differ. Prefer slots over copied pages.

### Already in use

**Published frontend.** `php artisan blog:publish` copies pages or components into `resources/js/vendor/blog/`. The Vite plugin and Inertia `blog::` resolver use the site copy first. `php artisan blog:overrides` lists copies and flags package files that changed since publish. Use this for listing-card layout, show-page structure, and other page-level design.

**Slots.** Public pages expose `Head`, `IndexHero`, and `PostFooter` through `BlogSlotsProvider`. A site fills those without copying a whole page. Prefer this for a heading, meta tags, or a call to action.

**Host layouts.** Controllers render `blog::site/*` and `blog::dashboard/*`. The host's `createInertiaApp` layout callback wraps those pages in the site layout.

**Config.** `config/blog.php` holds host values: user model, permission names, public visibility, route prefixes, timezone, media disk, social defaults. Publish with `vendor:publish --tag=blog-config`.

**Service provider bindings.** Defaults for `BlogAuthorizer`, `BlogVisibility`, `BlogMediaStore`, and `ToolCallRecorder` are container singletons. A host replaces any of them by binding its own implementation.

**Contracts.** The host user model implements `BlogAuthor`. Authorization, visibility, and media storage go through contracts so the package never imports `App\...`.

**Published config and migrations.** Sites publish these under stable names and keep their own copies. Do not rename shipped migrations.

**CSS tokens.** Blog styles use the host's shadcn tokens, plus optional `--color-slate-deep` and `--color-brand`. Brand color lives in the site stylesheet.

**Route mounting.** `Blog::publicRoutes()` and `Blog::dashboardRoutes()` are mounted by the host, with the host's prefix, middleware, and name prefix.

### Planned

**Resource classes.** Controllers currently construct `PostExcerptResource` and `PostResource` directly. A site that needs extra listing fields, or a different card payload, should be able to bind or configure its own resource instead of editing the package resource for one consumer. Until that extension point exists, add fields to the package resource only when every consumer needs them; otherwise keep site-only fields in the host.

**More slots.** If several sites need to replace the same region of a page (listing cards, show-page meta row), add a slot or other extension point rather than changing the default markup for one brand.

## How to decide

1. Would every site that installs this package want this change? If yes, it can be a core feature.
2. If no, can the site do it with a slot, config, binding, or published file? If yes, do that in the site.
3. If the site cannot override it yet, add an extension point to the package, then implement the site-specific behavior in the host.
4. Do not put one site's look, copy, or homepage wiring into this repository.
