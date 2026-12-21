<?php

namespace Alsbury\Blog;

use Alsbury\Blog\Contracts\BlogAuthor;
use Alsbury\Blog\Http\Middleware\EnsureBlogIsVisible;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;

/**
 * Entry points the host uses to reach the Blog.
 */
final class Blog
{
    /**
     * The host's user model, named by `blog.user_model`.
     *
     * @return class-string<Model&BlogAuthor>
     *
     * @throws InvalidArgumentException
     */
    public static function userModel(): string
    {
        $model = config('blog.user_model');

        if (! is_string($model) || ! is_subclass_of($model, Model::class) || ! is_subclass_of($model, BlogAuthor::class)) {
            throw new InvalidArgumentException('blog.user_model must name an Eloquent model that implements '.BlogAuthor::class.'.');
        }

        return $model;
    }

    /**
     * Registers the public Blog: the index, Tag archives and Posts, named
     * blog.index, blog.tag and blog.show, behind EnsureBlogIsVisible.
     */
    public static function publicRoutes(string $prefix = 'blog'): void
    {
        Route::prefix($prefix)
            ->middleware(EnsureBlogIsVisible::class)
            ->group(__DIR__.'/../routes/public.php');
    }

    /**
     * Registers the dashboard routes for Posts, Tags, images and Post
     * Documents. Call it inside the host's own dashboard group, which sets
     * the auth middleware, URL prefix and name prefix. Set
     * `blog.routes.dashboard_name_prefix` to that name prefix.
     */
    public static function dashboardRoutes(): void
    {
        Route::group([], __DIR__.'/../routes/dashboard.php');
    }

    /**
     * The full name of a dashboard route, such as "admin.posts.index" for
     * "posts.index" when the host mounts the dashboard under "admin.".
     */
    public static function dashboardRoute(string $name): string
    {
        return config('blog.routes.dashboard_name_prefix', '').$name;
    }

    /**
     * An absolute URL on the configured site address, whatever host served
     * the request, so canonical URLs never vary.
     */
    public static function siteUrl(string $path): string
    {
        if (preg_match('#^https?://#i', $path) === 1) {
            return $path;
        }

        return rtrim((string) config('app.url'), '/').'/'.ltrim($path, '/');
    }
}
