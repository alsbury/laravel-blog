<?php

namespace Alsbury\Blog\Http\Controllers\Site;

use Alsbury\Blog\Actions\RestorePostRevision;
use Alsbury\Blog\Contracts\BlogVisibility;
use Alsbury\Blog\Enums\PostStatus;
use Alsbury\Blog\Http\Resources\PostExcerptResource;
use Alsbury\Blog\Http\Resources\PostResource;
use Alsbury\Blog\Http\Resources\TagResource;
use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Models\PostImage;
use Alsbury\Blog\Models\PostRevision;
use Alsbury\Blog\Models\PostSlugRedirect;
use Alsbury\Blog\Models\Tag;
use Alsbury\Blog\Support\BlogDate;
use Alsbury\Blog\Support\PostSeo;
use Alsbury\Blog\Support\PreviewLink;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class BlogController
{
    private const int RELATED_LIMIT = 3;

    public function index(Request $request): Response
    {
        return $this->renderIndex(Post::query()->published(), null, trim((string) $request->query('q')));
    }

    public function tag(Tag $tag): Response
    {
        $posts = Post::query()->published()->whereHas('tags', fn (Builder $query) => $query->whereKey($tag->id));

        abort_unless($posts->exists(), 404);

        return $this->renderIndex($posts, $tag, '');
    }

    public function show(Request $request, BlogVisibility $blogVisibility, string $slug): Response|RedirectResponse|HttpResponse
    {
        $isRevisionPreview = $request->has('revision');

        if ($isRevisionPreview && $request->user() === null) {
            return redirect()->guest(route('login'));
        }

        if ($isRevisionPreview) {
            Gate::authorize('preview', Post::class);
        }

        $canPreview = (bool) $request->user()?->can('preview', Post::class);
        $isBlogVisible = $blogVisibility->isVisibleTo($request->user());

        $post = Post::query()->with(['author.authorProfile', 'tags', 'featuredImage', 'socialImage'])->where('slug', $slug)->first();

        if ($post === null) {
            $target = PostSlugRedirect::query()->where('old_slug', $slug)->first()?->post;

            abort_unless($target !== null && $this->isShownTo($request, $target, $isBlogVisible, $canPreview), 404);

            $redirect = redirect()->route('blog.show', ['slug' => $target->slug, ...$request->only('revision', 'preview')], 301);

            return PreviewLink::opens($target, $request->query('preview')) ? $this->keptPrivate($redirect) : $redirect;
        }

        abort_unless($this->isShownTo($request, $post, $isBlogVisible, $canPreview), 404);

        if ($isRevisionPreview) {
            return $this->showRevision($request, $post);
        }

        $isPreview = $post->status !== PostStatus::Published;

        $response = Inertia::render('blog::site/show', [
            'post' => (new PostResource($post))->resolve(),
            'isPreview' => $isPreview,
            'related' => $isBlogVisible ? PostExcerptResource::collection($this->relatedTo($post))->resolve() : [],
            'seo' => PostSeo::for($post),
        ])->toResponse($request);

        return $isPreview || PreviewLink::opens($post, $request->query('preview')) ? $this->keptPrivate($response) : $response;
    }

    /**
     * Published Posts show to everyone; Drafts and Scheduled Posts to Staff
     * who can preview them, or to anyone with the Post's Preview Link. While
     * the Blog is hidden from the viewer, only the Preview Link opens a Post.
     */
    private function isShownTo(Request $request, Post $post, bool $isBlogVisible, bool $canPreview): bool
    {
        $hasPreviewLink = PreviewLink::opens($post, $request->query('preview'));

        if (! $isBlogVisible) {
            return $hasPreviewLink;
        }

        return $post->status === PostStatus::Published || $canPreview || $hasPreviewLink;
    }

    /**
     * A Revision rendered in the public Post layout at the Post's current
     * URL, under a banner, for Staff deciding whether to restore it. It shows
     * the Tags a restore would keep.
     */
    private function showRevision(Request $request, Post $post): HttpResponse
    {
        $revision = $post->revisions()->find($request->integer('revision'));

        abort_unless($revision instanceof PostRevision, 404);

        $snapshot = $revision->snapshot();
        $shown = (clone $post)
            ->forceFill(collect($snapshot)->except(['slug', 'tags'])->all())
            ->setRelation('tags', Tag::query()->whereIn('name', RestorePostRevision::tagsOf($revision)['kept'])->orderBy('name')->get())
            ->setRelation('featuredImage', $snapshot['featured_image_id'] === null ? null : PostImage::query()->find($snapshot['featured_image_id']))
            ->setRelation('socialImage', $snapshot['social_image_id'] === null ? null : PostImage::query()->find($snapshot['social_image_id']));
        $isScheduledOrPublished = $post->status !== PostStatus::Draft;

        $response = Inertia::render('blog::site/show', [
            'post' => (new PostResource($shown))->resolve(),
            'isPreview' => true,
            'related' => [],
            'seo' => PostSeo::for($shown),
            'revision' => [
                'id' => $revision->id,
                'savedAt' => BlogDate::local($revision->created_at)?->format('F j, Y \a\t g:i A'),
                'isScheduledOrPublished' => $isScheduledOrPublished,
                'canRestore' => Gate::allows('restoreRevision', $post),
                'postId' => $post->id,
            ],
        ])->toResponse($request);

        return $this->keptPrivate($response);
    }

    /**
     * Keeps a page that shows unpublished content out of search engines,
     * shared caches, and the referrer header of links followed from it.
     */
    private function keptPrivate(HttpResponse $response): HttpResponse
    {
        $response->headers->add([
            'X-Robots-Tag' => 'noindex, nofollow',
            'Referrer-Policy' => 'no-referrer',
            'Cache-Control' => 'private, no-store',
        ]);

        return $response;
    }

    /**
     * @param  Builder<Post>  $posts
     */
    private function renderIndex(Builder $posts, ?Tag $activeTag, string $search): Response
    {
        if ($search !== '') {
            $posts->matchingSearch($search);
        }

        $tags = Tag::query()
            ->withPublishedPosts()
            ->orderBy('name')
            ->get();

        return Inertia::render('blog::site/index', [
            'posts' => PostExcerptResource::collection(
                $posts->newestPublishedFirst()->with(['author.authorProfile', 'tags', 'featuredImage'])->paginate((int) config('blog.per_page'))->withQueryString()
            ),
            'tags' => TagResource::collection($tags)->resolve(),
            'activeTag' => $activeTag === null ? null : (new TagResource($activeTag))->resolve(),
            'search' => $search,
        ]);
    }

    /**
     * Up to three other Published Posts: those sharing a Tag with this one,
     * newest first, then the newest of the rest to fill any space left.
     *
     * @return Collection<int, Post>
     */
    private function relatedTo(Post $post): Collection
    {
        $tagIds = $post->tags->modelKeys();

        $related = $tagIds === [] ? new Collection : Post::query()
            ->published()
            ->whereKeyNot($post->id)
            ->whereHas('tags', fn (Builder $query) => $query->whereKey($tagIds))
            ->newestPublishedFirst()
            ->with(['author.authorProfile', 'tags', 'featuredImage'])
            ->limit(self::RELATED_LIMIT)
            ->get();

        if ($related->count() >= self::RELATED_LIMIT) {
            return $related;
        }

        return $related->concat(Post::query()
            ->published()
            ->whereKeyNot([$post->id, ...$related->modelKeys()])
            ->newestPublishedFirst()
            ->with(['author.authorProfile', 'tags', 'featuredImage'])
            ->limit(self::RELATED_LIMIT - $related->count())
            ->get());
    }
}
