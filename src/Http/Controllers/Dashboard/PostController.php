<?php

namespace Alsbury\Blog\Http\Controllers\Dashboard;

use Alsbury\Blog\Actions\RestorePostRevision;
use Alsbury\Blog\Actions\SavePost;
use Alsbury\Blog\Blog;
use Alsbury\Blog\Enums\PostListFilter;
use Alsbury\Blog\Enums\PostStatus;
use Alsbury\Blog\Http\Requests\SavePostRequest;
use Alsbury\Blog\Http\Resources\DashboardPostResource;
use Alsbury\Blog\Http\Resources\EditablePostResource;
use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Models\PostRevision;
use Alsbury\Blog\Models\Tag;
use Alsbury\Blog\Support\PostRevisionList;
use Alsbury\Blog\Support\PreviewLink;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PostController
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Post::class);

        $filter = PostListFilter::tryFrom((string) $request->query('status'));
        $search = trim((string) $request->query('search'));

        $posts = Post::query()
            ->with('tags')
            ->when($filter, fn (Builder $query, PostListFilter $filter) => $filter->apply($query))
            ->when($search !== '', fn (Builder $query) => $query->titleContains($search))
            ->draftsThenNewest()
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('blog::dashboard/posts/index', [
            'posts' => DashboardPostResource::collection($posts),
            'filters' => [
                'status' => $filter?->value,
                'search' => $search,
            ],
            'importMatch' => session(PostDocumentController::MATCH_SESSION_KEY),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Post::class);

        return Inertia::render('blog::dashboard/posts/edit', [
            'post' => null,
            'imported' => $this->importedDocument(),
            'publicUrl' => null,
            'previewLink' => null,
            'canPublish' => Gate::allows('publish', Post::class),
            'tagNames' => $this->tagNames(),
            'timezone' => config('blog.timezone'),
        ]);
    }

    public function store(SavePostRequest $request, SavePost $savePost): RedirectResponse
    {
        Gate::authorize('create', Post::class);
        $changes = $request->postChanges();
        $this->authorizePublishing(null, $changes);

        return $this->backToEditor($savePost->handle($request->user(), null, $changes, source: $request->revisionSource()));
    }

    public function edit(Request $request, Post $post, PostRevisionList $revisionList): Response
    {
        Gate::authorize('update', $post);

        return Inertia::render('blog::dashboard/posts/edit', [
            'post' => (new EditablePostResource($post))->resolve(),
            'imported' => $this->importedDocument(),
            'publicUrl' => route('blog.show', $post->slug),
            'previewLink' => PreviewLink::shareableFor($post),
            'canPublish' => Gate::allows('publish', Post::class),
            'canRestoreRevisions' => Gate::allows('restoreRevision', $post),
            'tagNames' => $this->tagNames(),
            'timezone' => config('blog.timezone'),
            'revisions' => Inertia::defer(fn (): array => $revisionList->summaries($post)),
            'revisionDiff' => Inertia::optional(function () use ($request, $post, $revisionList): ?array {
                $revision = $post->revisions()->find($request->integer('revision'));

                return $revision instanceof PostRevision
                    ? $revisionList->diff($post, $revision, againstCurrent: $request->query('compare') === 'current')
                    : null;
            }),
        ]);
    }

    public function update(SavePostRequest $request, Post $post, SavePost $savePost): RedirectResponse
    {
        Gate::authorize('update', $post);
        $changes = $request->postChanges();
        $this->authorizePublishing($post, $changes);

        return $this->backToEditor($savePost->handle($request->user(), $post, $changes, source: $request->revisionSource()));
    }

    public function destroy(Post $post): RedirectResponse
    {
        Gate::authorize('delete', $post);

        $post->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Post deleted. Restore it as a Draft from the Deleted tab.']);

        return to_route(Blog::dashboardRoute('posts.index'));
    }

    public function restore(Post $post): RedirectResponse
    {
        Gate::authorize('restore', $post);

        $post->restore();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Post restored as a Draft.']);

        return to_route(Blog::dashboardRoute('posts.edit'), $post);
    }

    /**
     * Put the Post's content back as the Revision recorded it, as a new save.
     *
     * @throws ValidationException
     */
    public function restoreRevision(Request $request, Post $post, PostRevision $revision, RestorePostRevision $restorePostRevision): RedirectResponse
    {
        Gate::authorize('restoreRevision', $post);

        try {
            $restored = $restorePostRevision->handle($request->user(), $post, $revision);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages([
                'revision' => 'This Revision can’t be restored: '.implode(' ', Arr::flatten($exception->errors())),
            ]);
        }

        $message = match (true) {
            $restored['post']->recordedRevision === null => 'The Post already matches that Revision.',
            $restored['dropped_tags'] !== [] => 'Revision restored. Tags left off (deleted or renamed since): '.implode(', ', $restored['dropped_tags']).'.',
            default => 'Revision restored.',
        };

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route(Blog::dashboardRoute('posts.edit'), $post);
    }

    public function forceDestroy(Post $post): RedirectResponse
    {
        Gate::authorize('forceDelete', $post);

        abort_unless($post->trashed(), 404);

        $post->forceDelete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Post deleted permanently.']);

        return to_route(Blog::dashboardRoute('posts.index'), ['status' => PostListFilter::Deleted->value]);
    }

    /**
     * The Post Document the editor is filled from: the one just imported, or,
     * after a failed save of an imported document, what was submitted, so
     * the save that succeeds still records an imported Revision.
     *
     * @return array<string, mixed>|null
     */
    private function importedDocument(): ?array
    {
        $imported = session(PostDocumentController::SESSION_KEY);

        if (is_array($imported)) {
            return $imported;
        }

        if (! filter_var(session()->getOldInput('imported'), FILTER_VALIDATE_BOOLEAN)) {
            return null;
        }

        $text = fn (string $field): string => is_string($value = session()->getOldInput($field)) ? $value : '';
        $tags = session()->getOldInput('tags');

        return [
            'title' => $text('title'),
            'slug' => $text('slug'),
            'excerpt' => $text('excerpt'),
            'meta_description' => $text('meta_description'),
            'canonical_url' => $text('canonical_url'),
            'published_at' => $text('published_at'),
            'tags' => is_array($tags) ? array_values(array_filter($tags, is_string(...))) : [],
            'featured_image' => '',
            'body' => $text('body'),
        ];
    }

    /**
     * @return list<string>
     */
    private function tagNames(): array
    {
        return array_values(Tag::query()->orderBy('name')->pluck('name')->all());
    }

    /**
     * Giving a Post a publish date, or changing a Post that is already
     * Scheduled or Published (including unpublishing it), needs the publish
     * ability on top of update.
     *
     * @param  array<string, mixed>  $changes
     */
    private function authorizePublishing(?Post $post, array $changes): void
    {
        $isScheduledOrPublished = $post !== null && $post->status !== PostStatus::Draft;

        if ($isScheduledOrPublished || ($changes['published_at'] ?? null) !== null) {
            Gate::authorize('publish', Post::class);
        }
    }

    /**
     * Confirm the save and return to the saved Post's editor.
     */
    private function backToEditor(Post $post): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Post saved.']);

        return to_route(Blog::dashboardRoute('posts.edit'), $post);
    }
}
