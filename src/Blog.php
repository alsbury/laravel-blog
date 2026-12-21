<?php

namespace Alsbury\Blog;

use Alsbury\Blog\Contracts\BlogAuthor;
use Alsbury\Blog\Http\Controllers\Settings\AuthorProfileController;
use Alsbury\Blog\Http\Middleware\EnsureBlogIsVisible;
use Alsbury\Blog\Http\Middleware\ShareBlogRoutes;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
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
     * A factory for the host's user model, used by the Blog's own factories.
     * Uses the model's factory() when it has one, so #[UseFactory] and
     * newFactory() are honoured, and Laravel's naming convention otherwise.
     *
     * @return Factory<Model&BlogAuthor>
     */
    public static function userFactory(): Factory
    {
        $model = self::userModel();

        if (method_exists($model, 'factory')) {
            /** @var Factory<Model&BlogAuthor> */
            return $model::factory();
        }

        return Factory::factoryForModel($model);
    }

    /**
     * Registers the public Blog: the index, Tag archives and Posts, named
     * blog.index, blog.tag and blog.show, behind EnsureBlogIsVisible.
     */
    public static function publicRoutes(string $prefix = 'blog'): void
    {
        Route::prefix($prefix)
            ->middleware([EnsureBlogIsVisible::class, ShareBlogRoutes::class])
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
        Route::middleware(ShareBlogRoutes::class)->group(__DIR__.'/../routes/dashboard.php');
    }

    /**
     * Registers the Author profile routes, author-profile.update and
     * author-profile.photo.destroy, under settings/profile/author. Call it
     * inside the host's authenticated settings group; the form sits on the
     * host's profile settings page and each save redirects back to it.
     */
    public static function authorProfileRoutes(): void
    {
        Route::group([], __DIR__.'/../routes/settings.php');
    }

    /**
     * The Author profile form's props for a Staff User: its values,
     * prefilled from the account until a profile is saved, and the URLs it
     * posts to.
     *
     * @return array{values: array<string, string|null>, urls: array{update: string, removePhoto: string}}
     */
    public static function authorProfileForm(BlogAuthor&Model $user): array
    {
        $author = $user->authorProfile;

        return [
            'values' => [
                'display_name' => $author->display_name ?? $user->bylineName(),
                'job_title' => $author?->job_title,
                'bio' => $author?->bio,
                'photo_url' => $author?->photoUrl(192),
                'linkedin_url' => $author?->linkedin_url,
                'website_url' => $author?->website_url,
                'github_url' => $author?->github_url,
            ],
            'urls' => [
                'update' => action([AuthorProfileController::class, 'update']),
                'removePhoto' => action([AuthorProfileController::class, 'destroyPhoto']),
            ],
        ];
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
     * The Blog's routes for its React pages: each name inside the package,
     * such as "posts.edit", mapped to its URI on this site. The site's
     * dashboard home is added as "dashboard.home" when
     * `blog.routes.dashboard_home` names it.
     *
     * @return array<string, string>
     */
    public static function frontendRoutes(): array
    {
        $prefix = (string) config('blog.routes.dashboard_name_prefix', '');
        $routes = [];

        foreach (Route::getRoutes()->getRoutesByName() as $name => $route) {
            $controller = $route->getControllerClass();

            if ($controller === null || ! str_starts_with($controller, 'Alsbury\\Blog\\Http\\Controllers\\')) {
                continue;
            }

            $routes[$prefix !== '' && str_starts_with($controller, 'Alsbury\\Blog\\Http\\Controllers\\Dashboard\\') ? Str::after($name, $prefix) : $name] = $route->uri();
        }

        $home = config('blog.routes.dashboard_home');

        if (is_string($home) && ($homeRoute = Route::getRoutes()->getByName($home)) instanceof RoutingRoute) {
            $routes['dashboard.home'] = $homeRoute->uri();
        }

        ksort($routes);

        return $routes;
    }

    /**
     * The Vite entry for an Inertia page, relative to the site's root, for
     * the site's root view to preload: a `blog::` page from the site's
     * published copy or the package, and any other page from
     * resources/js/pages.
     */
    public static function pageEntry(string $component): string
    {
        if (! str_starts_with($component, 'blog::')) {
            return "resources/js/pages/{$component}.tsx";
        }

        $page = Str::after($component, 'blog::').'.tsx';

        foreach (BlogServiceProvider::pagePaths() as $path) {
            $file = realpath($path.'/'.$page);

            if ($file !== false) {
                return ltrim(Str::after($file, (string) realpath(base_path())), '/');
            }
        }

        throw new InvalidArgumentException("The Blog has no page [{$component}].");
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
