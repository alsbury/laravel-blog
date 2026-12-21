<?php

namespace Alsbury\Blog\Mcp\Tools;

use Alsbury\Blog\Actions\SavePost;
use Alsbury\Blog\Enums\OnExistingPost;
use Alsbury\Blog\Enums\PostStatus;
use Alsbury\Blog\Enums\RevisionSource;
use Alsbury\Blog\Http\Requests\ImportPostRequest;
use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Models\PostRevision;
use Alsbury\Blog\Mcp\ToolCall;
use Alsbury\Blog\Support\PostDocument;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use League\CommonMark\Extension\FrontMatter\Exception\InvalidFrontMatterException;

/**
 * @phpstan-import-type PostDocumentFields from PostDocument
 */
#[Name('import-post')]
#[Description('Import a Post Document (see the post-template resource) as a new Draft. When its Slug, or an old Slug, belongs to a Post, the import is refused until on_existing says what to do: "update" makes the document the whole Draft (a deleted Post must be restored first), or "new" creates another Draft with a -2 Slug. Updating through an old Slug keeps the current Slug. Never publishes, and never changes a Featured Image, Author, or published date; the document\'s published_at comes back as suggested_published_at.')]
#[IsDestructive(false)]
class ImportPostTool extends BlogTool
{
    /**
     * The document fields an import saves. The Featured Image and the
     * published date are read but never saved.
     *
     * @var list<string>
     */
    private const array SAVED_FIELDS = ['title', 'slug', 'excerpt', 'body', 'meta_description', 'canonical_url', 'tags'];

    public function shouldRegister(Request $request): bool
    {
        return $request->user()?->can('create', Post::class) ?? false;
    }

    public function handle(Request $request, SavePost $savePost, PostDocument $postDocument): ResponseFactory
    {
        $actor = $this->actor($request);

        return $this->record($actor, function (ToolCall $activity) use ($request, $savePost, $postDocument, $actor): ResponseFactory {
            Gate::authorize('create', Post::class);

            $validated = $request->validate([
                'document' => ['required', 'string', 'max:'.(ImportPostRequest::MAX_KILOBYTES * 1024)],
                'on_existing' => ['nullable', Rule::enum(OnExistingPost::class)],
            ], [
                'on_existing.enum' => 'Choose "update" to update the matching Draft, or "new" to create a new Post.',
            ]);
            $onExisting = OnExistingPost::tryFrom($validated['on_existing'] ?? '');

            $document = $this->parse($postDocument, $validated['document']);
            $activity->titled($document['title'])->touching(array_keys(array_filter(
                array_intersect_key($document, array_flip(self::SAVED_FIELDS)),
                fn (mixed $value): bool => $value !== '' && $value !== [],
            )));

            $match = $postDocument->matchingPost($document['slug']);
            $existing = null;

            if ($match !== null) {
                $activity->about($match);

                if ($onExisting === OnExistingPost::Update) {
                    $existing = $this->draftToUpdate($match);
                    $document['slug'] = $existing->slug;
                } elseif ($onExisting === OnExistingPost::New) {
                    $document['slug'] = $postDocument->freeSlug($document['slug']);
                } else {
                    throw ValidationException::withMessages(['on_existing' => $this->askAboutMatch($match, $document['slug'])]);
                }
            }

            $before = PostRevision::snapshotOf($existing ?? new Post(['title' => '', 'slug' => '', 'body' => '']));
            $post = $savePost->handle($actor, $existing, $this->changes($document), source: RevisionSource::Imported, agentConnectionId: $actor->agentConnectionId());
            $changed = PostRevision::changedFields($before, PostRevision::snapshotOf($post));
            $activity->about($post)->touching($changed);

            return $this->respond(
                $this->summary($post, $existing !== null, $document),
                [
                    'post' => $this->postDetails($post),
                    'changed' => $changed,
                    'suggested_published_at' => $this->isoDate($document['published_at']),
                ],
            );
        });
    }

    /**
     * @return PostDocumentFields
     *
     * @throws ValidationException
     */
    private function parse(PostDocument $postDocument, string $markdown): array
    {
        try {
            return $postDocument->parse($markdown);
        } catch (InvalidFrontMatterException) {
            throw ValidationException::withMessages(['document' => 'The front matter is not valid YAML.']);
        }
    }

    /**
     * What the Agent must ask the User before importing a document whose Slug
     * belongs to a Post. A deleted Post can't be updated until it is restored.
     */
    private function askAboutMatch(Post $match, string $slug): string
    {
        if ($match->trashed()) {
            return "The Slug '{$slug}' belongs to the deleted {$match->status->noun()} '{$match->title}'. Ask the User whether to create a new Post, then import again with on_existing \"new\"; to update that Post, restore it first.";
        }

        return "The Slug '{$slug}' belongs to the {$match->status->noun()} '{$match->title}'. Ask the User whether to update that Post or create a new one, then import again with on_existing \"update\" or \"new\".";
    }

    /**
     * An import updates Drafts only; Scheduled and Published Posts are
     * changed with update-post, which asks first, and a deleted Post must be
     * restored first.
     *
     * @throws ValidationException
     */
    private function draftToUpdate(Post $post): Post
    {
        Gate::authorize('update', $post);
        $this->ensureIsNotDeleted($post);

        if ($post->status !== PostStatus::Draft) {
            throw ValidationException::withMessages(['on_existing' => "'{$post->title}' is a {$post->status->noun()}; use update-post to change it."]);
        }

        return $post;
    }

    /**
     * The document as the whole Post: every field it covers, with missing
     * optional fields cleared.
     *
     * @param  PostDocumentFields  $document
     * @return array{title: string, slug: string|null, excerpt: string|null, body: string, meta_description: string|null, canonical_url: string|null, tags: list<string>}
     */
    private function changes(array $document): array
    {
        return [
            'title' => $document['title'],
            'slug' => $this->nullWhenEmpty($document['slug']),
            'excerpt' => $this->nullWhenEmpty($document['excerpt']),
            'body' => $document['body'],
            'meta_description' => $this->nullWhenEmpty($document['meta_description']),
            'canonical_url' => $this->nullWhenEmpty($document['canonical_url']),
            'tags' => $document['tags'],
        ];
    }

    private function nullWhenEmpty(string $value): ?string
    {
        return $value === '' ? null : $value;
    }

    /**
     * @param  PostDocumentFields  $document
     */
    private function summary(Post $post, bool $updated, array $document): string
    {
        $summary = $updated
            ? "Updated the Draft '{$post->title}' from the document."
            : "Imported the Draft '{$post->title}'.";

        if ($document['featured_image'] !== '') {
            $summary .= ' Add the Featured Image in the editor; an import never attaches it.';
        }

        return $summary;
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'document' => $schema->string()->description('The Post Document: Markdown with YAML front matter, as in the post-template resource.')->required(),
            'on_existing' => $schema->string()->enum(array_column(OnExistingPost::cases(), 'value'))->description("Only when the document's Slug belongs to a Post, and only as the User chose: \"update\" makes the document that Draft's whole content, \"new\" creates another Draft with a -2 Slug."),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function outputSchema(JsonSchema $schema): array
    {
        return [
            ...$this->writeOutputSchema($schema),
            'suggested_published_at' => $schema->string()->nullable()->description("The document's published_at, ISO 8601 in the Blog timezone, never saved. Offer to publish with it through publish-post.")->required(),
        ];
    }
}
