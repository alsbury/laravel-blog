<?php

namespace Alsbury\Blog\Http\Middleware;

use Alsbury\Blog\Contracts\BlogVisibility;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBlogIsVisible
{
    public function __construct(private BlogVisibility $blogVisibility) {}

    /**
     * A Post page carrying a Preview Link token passes through: the Blog
     * controller checks the token, since only it knows which Post is asked for.
     * A Revision preview never opens through a Preview Link, so it doesn't.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('blog.show') && $request->filled('preview') && ! $request->has('revision')) {
            return $next($request);
        }

        abort_unless($this->blogVisibility->isVisibleTo($request->user()), 404);

        return $next($request);
    }
}
