# AGENTS.md

Guidance for AI coding agents working on `alsbury/laravel-blog`.

## What this is

A Laravel package (`Alsbury\Blog`) providing a Markdown Blog, a dashboard editor and MCP tools for Laravel 13 + Inertia React sites. It is being extracted from [alsbury.net](https://alsbury.net). The domain (models, actions, policies, Markdown), routes and controllers live here; MCP tools and the React pages move in over later releases.

## Where the code lives

- This repository is the package's home. Make every change here, on a branch, through a pull request to `main`.
- Sites install it from Packagist. To try an unreleased change in a site, point that site at a branch with a Composer VCS repository or a local path repository, and don't commit that override.
- Releases are git tags (`vX.Y.Z`) on this repository's `main`.

## Layout

```
config/blog.php           Package config, merged under the `blog` key
docs/                     Contribution philosophy and other package docs
database/factories/       Model factories (Alsbury\Blog\Database\Factories)
database/migrations/      Blog migrations, published to a site under these exact names
routes/public.php         Public Blog routes, loaded by Blog::publicRoutes()
routes/dashboard.php      Dashboard routes, loaded by Blog::dashboardRoutes()
src/Blog.php              Entry points for hosts, such as Blog::userModel()
src/BlogServiceProvider.php
src/Actions/              SavePost, SaveTag, image processing, Revision restore
src/Authorization/        Default BlogAuthorizer
src/Console/              blog:prune-images
src/Contracts/            What a host implements or may replace: BlogAuthor, BlogAuthorizer, BlogVisibility, BlogMediaStore
src/Enums/                BlogAbility, PostStatus and other Blog enums
src/Http/                 Controllers, form requests, API resources and EnsureBlogIsVisible
src/Media/                Default BlogMediaStore for S3-compatible disks
src/Models/               Post, Tag, PostImage, PostRevision, PostSlugRedirect, Author
src/Policies/             PostPolicy and TagPolicy, attached to the models with #[UsePolicy]
src/Support/              Markdown rendering, SEO, prefixed embed blocks, Post Documents, Preview Links, dates, slugs
src/Visibility/           Default BlogVisibility
tests/                    Pest suite on Orchestra Testbench
workbench/                The bare host the suite runs in: a User that implements BlogAuthor
```

## Rules

- **Never import the host app.** Nothing under `src/` may use `App\...`. The site enforces this with an architecture test. Reach the host only through the contracts, config, or the container.
- **Stay reusable and brand-agnostic.** Do not change core behavior unless the change is a core feature every consumer should get. Site-specific look, copy, or wiring belongs in the host through overrides (published frontend, slots, config, contract bindings). No Alsbury or Rachael Alsbury Photos branding or hardcoding. See `docs/contribution-philosophy.md`.
- **No site-specific values.** Permission names, URL prefixes, route name prefixes, credentials and disk names come from config, never from code. Build dashboard route names with `Blog::dashboardRoute()`.
- **Public API is semver.** Contracts, config keys, route names, migrations and MCP tool names and inputs are public. Changing or removing one is a breaking change.
- Follow Laravel conventions: constructor property promotion, explicit return and parameter types, PHPDoc over inline comments, curly braces on every control structure.
- Format with Pint. The code must pass Larastan at level 7.
- Every change needs a Pest test in `tests/` (run `composer test`). Test how a particular site wires the Blog in from that site's own suite.
- Never rename or re-timestamp a shipped migration. Sites skip a published migration by its file name, so a rename would duplicate it. Change the schema with a new migration.

## Commit messages

Use [Conventional Commits 1.0.0](https://www.conventionalcommits.org/en/v1.0.0/). This applies to every commit that touches `packages/blog`, since those commits become this repository's history.

```
<type>(<optional scope>): <description>

[optional body]

[optional footer(s)]
```

- **Types:** `feat`, `fix`, `docs`, `refactor`, `test`, `perf`, `build`, `ci`, `chore`, `style`, `revert`.
- **Scopes** (optional): `contracts`, `config`, `models`, `actions`, `http`, `mcp`, `ui`, `migrations`.
- Write the description in the imperative mood and lower case, with no trailing period: `feat(contracts): add BlogVisibility`.
- Mark a breaking change with `!` after the type or scope, plus a `BREAKING CHANGE:` footer that says what to change: `feat(config)!: rename blog.public to blog.enabled`.
- `feat` bumps the minor version, `fix` and `perf` bump the patch, and a breaking change bumps the major (the minor before 1.0).
