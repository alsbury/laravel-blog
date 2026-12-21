# AGENTS.md

Guidance for AI coding agents working on `alsbury/laravel-blog`.

## What this is

A Laravel package (`Alsbury\Blog`) providing a Markdown Blog, a dashboard editor and MCP tools for Laravel 13 + Inertia React sites. It is being extracted from [alsbury.net](https://alsbury.net). Version 0.1 contains only the host contracts; the rest moves in over later releases.

## Where the code lives

- Development happens in the alsbury.net site repository, under `packages/blog`. That site installs this package through a Composer path repository.
- This repository is produced with `git subtree split --prefix=packages/blog`. Don't commit here directly. Make the change under `packages/blog` in the site repository, then split and push.
- Releases are git tags (`vX.Y.Z`) on this repository's `main`.

## Layout

```
config/blog.php           Package config, merged under the `blog` key
src/BlogServiceProvider.php
src/Contracts/            What a host implements: BlogAuthor, BlogAuthorizer, BlogVisibility
src/Enums/                BlogAbility and other Blog enums
src/Authorization/        Default BlogAuthorizer
src/Visibility/           Default BlogVisibility
```

## Rules

- **Never import the host app.** Nothing under `src/` may use `App\...`. The site enforces this with an architecture test. Reach the host only through the contracts, config, or the container.
- **No site-specific values.** Permission names, URL prefixes, credentials and disk names come from config, never from code.
- **Public API is semver.** Contracts, config keys, route names, migrations and MCP tool names and inputs are public. Changing or removing one is a breaking change.
- Follow Laravel conventions: constructor property promotion, explicit return and parameter types, PHPDoc over inline comments, curly braces on every control structure.
- Format with Pint. The code must pass Larastan at level 7.
- Every change needs a Pest test. Until this package has its own Testbench suite, tests live in the host site.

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
