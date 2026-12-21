<?php

namespace Alsbury\Blog\Http\Middleware;

use Alsbury\Blog\Blog;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shares the Blog's routes with its React pages as `blogRoutes`, so they
 * build URLs without the site's generated route helpers.
 */
class ShareBlogRoutes
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        Inertia::share('blogRoutes', fn (): array => Blog::frontendRoutes());

        return $next($request);
    }
}
