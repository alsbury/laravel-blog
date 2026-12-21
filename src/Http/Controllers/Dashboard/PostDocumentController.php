<?php

namespace Alsbury\Blog\Http\Controllers\Dashboard;

use Alsbury\Blog\Blog;
use Alsbury\Blog\Enums\OnExistingPost;
use Alsbury\Blog\Http\Requests\ImportPostRequest;
use Alsbury\Blog\Http\Requests\SavePostRequest;
use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Support\BlogDate;
use Alsbury\Blog\Support\PostDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use League\CommonMark\Extension\FrontMatter\Exception\InvalidFrontMatterException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Post Documents in the dashboard: import, download, and the template.
 *
 * @phpstan-import-type PostDocumentFields from PostDocument
 */
class PostDocumentController
{
    /**
     * The session key holding the imported document's fields for the editor.
     */
    public const string SESSION_KEY = 'importedPost';

    /**
     * The session key holding the Post whose Slug an import matched.
     */
    public const string MATCH_SESSION_KEY = 'importMatch';

    /**
     * Read a Post Document and open the editor filled from it, without
     * saving. When its Slug (or an old Slug) names a Post, ask first whether
     * to update that Post or create a new one, unless `on_existing` says. A
     * deleted Post can only be updated once it is restored.
     */
    public function store(ImportPostRequest $request, PostDocument $postDocument): RedirectResponse
    {
        Gate::authorize('create', Post::class);

        try {
            $document = $postDocument->parse((string) $request->file('file')?->get());
        } catch (InvalidFrontMatterException) {
            return back()->withErrors(['file' => 'The front matter is not valid YAML.']);
        }

        $match = $postDocument->matchingPost($document['slug']);

        if ($match === null) {
            return $this->toNewPostEditor($document);
        }

        return match ($request->onExisting()) {
            OnExistingPost::Update => $match->trashed()
                ? back()->withErrors(['on_existing' => "'{$match->title}' is deleted; restore it first."])
                : $this->toUpdateEditor($match, $document),
            OnExistingPost::New => $this->toNewPostEditor([...$document, 'slug' => $postDocument->freeSlug($document['slug'])]),
            null => back()->with(self::MATCH_SESSION_KEY, [
                'id' => $match->id,
                'title' => $match->title,
                'slug' => $match->slug,
                'status' => $match->status->value,
                'isDeleted' => $match->trashed(),
            ]),
        };
    }

    /**
     * Download the Post as its Post Document.
     */
    public function download(Post $post, PostDocument $postDocument): StreamedResponse
    {
        Gate::authorize('view', $post);

        return $this->markdownDownload($postDocument->render($post), "{$post->slug}.md");
    }

    /**
     * Download a sample Markdown document with every importable field filled in.
     */
    public function template(PostDocument $postDocument): StreamedResponse
    {
        Gate::authorize('create', Post::class);

        return $this->markdownDownload($postDocument->template(), 'post-template.md');
    }

    private function markdownDownload(string $markdown, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($markdown): void {
            echo $markdown;
        }, $filename, ['Content-Type' => 'text/markdown; charset=UTF-8']);
    }

    /**
     * @param  PostDocumentFields  $document
     */
    private function toNewPostEditor(array $document): RedirectResponse
    {
        session()->flash(self::SESSION_KEY, $this->editorFields($document));

        return to_route(Blog::dashboardRoute('posts.create'));
    }

    /**
     * Open the Post's editor with the document as the whole Post. The
     * publish date fills the editor's field only when the document has one.
     * A document matched through an old Slug keeps the Post's current Slug.
     *
     * @param  PostDocumentFields  $document
     */
    private function toUpdateEditor(Post $post, array $document): RedirectResponse
    {
        Gate::authorize('update', $post);

        session()->flash(self::SESSION_KEY, $this->editorFields([
            ...$document,
            'slug' => $post->slug,
            'published_at' => $document['published_at'] ?? $post->published_at,
        ]));

        return to_route(Blog::dashboardRoute('posts.edit'), $post);
    }

    /**
     * The document's fields in the shape of the editor's form. The Featured
     * Image is never attached; its URL only reminds the editor to add it.
     *
     * @param  PostDocumentFields  $document
     * @return array{title: string, slug: string, excerpt: string, meta_description: string, canonical_url: string, published_at: string, tags: list<string>, featured_image: string, body: string}
     */
    private function editorFields(array $document): array
    {
        return [
            'title' => $document['title'],
            'slug' => $document['slug'],
            'excerpt' => $document['excerpt'],
            'meta_description' => $document['meta_description'],
            'canonical_url' => $document['canonical_url'],
            'published_at' => BlogDate::local($document['published_at'])?->format(SavePostRequest::EDITOR_DATE_FORMAT) ?? '',
            'tags' => $document['tags'],
            'featured_image' => $document['featured_image'],
            'body' => $document['body'],
        ];
    }
}
