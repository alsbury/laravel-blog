<?php

namespace Alsbury\Blog\Http\Controllers\Dashboard;

use Alsbury\Blog\Actions\SaveTag;
use Alsbury\Blog\Blog;
use Alsbury\Blog\Http\Requests\SaveTagRequest;
use Alsbury\Blog\Http\Resources\DashboardTagResource;
use Alsbury\Blog\Models\Tag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TagController
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Tag::class);

        $deleted = $request->boolean('deleted');

        $tags = Tag::query()
            ->when($deleted, fn (Builder $query) => $query->onlyTrashed())
            ->withCount('posts')
            ->orderBy('name')
            ->get();

        return Inertia::render('blog::dashboard/tags/index', [
            'tags' => DashboardTagResource::collection($tags)->resolve(),
            'deleted' => $deleted,
        ]);
    }

    public function update(SaveTagRequest $request, Tag $tag, SaveTag $saveTag): RedirectResponse
    {
        Gate::authorize('update', $tag);

        $saveTag->handle($tag, $request->tagChanges());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tag saved.']);

        return to_route(Blog::dashboardRoute('tags.index'));
    }

    public function destroy(Tag $tag): RedirectResponse
    {
        Gate::authorize('delete', $tag);

        $tag->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tag deleted. Restore it from the Deleted view.']);

        return to_route(Blog::dashboardRoute('tags.index'));
    }

    public function restore(Tag $tag): RedirectResponse
    {
        Gate::authorize('restore', $tag);

        $tag->restore();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tag restored.']);

        return to_route(Blog::dashboardRoute('tags.index'));
    }

    public function forceDestroy(Tag $tag): RedirectResponse
    {
        Gate::authorize('forceDelete', $tag);

        abort_unless($tag->trashed(), 404);

        $tag->forceDelete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tag deleted permanently. Its Posts were kept.']);

        return to_route(Blog::dashboardRoute('tags.index'), ['deleted' => 1]);
    }
}
