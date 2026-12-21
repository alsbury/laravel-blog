<?php

namespace Alsbury\Blog\Mcp\Tools;

use Alsbury\Blog\Actions\SavePost;
use Alsbury\Blog\Contracts\BlogAuthor;
use Alsbury\Blog\Contracts\ToolCallRecorder;
use Alsbury\Blog\Enums\PostStatus;
use Alsbury\Blog\Enums\RevisionSource;
use Alsbury\Blog\Mcp\ToolCall;
use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Models\PostImage;
use Alsbury\Blog\Models\PostRevision;
use Alsbury\Blog\Models\Tag;
use Alsbury\Blog\Support\BlogDate;
use Alsbury\Blog\Support\PostMarkdownRenderer;
use Alsbury\Blog\Support\PostRevisionList;
use Alsbury\Blog\Support\PreviewLink;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\ObjectType;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use JsonException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Support\ValidationMessages;
use Throwable;

/**
 * Code the Blog tools share. Each tool decides its own visibility and
 * authorization; nothing here does.
 */
abstract class BlogTool extends Tool
{
    /**
     * The signed-in User the Agent acts for.
     *
     * @return BlogAuthor&Model
     *
     * @throws AuthenticationException
     */
    protected function actor(Request $request): BlogAuthor&Model
    {
        $user = $request->user();

        return $user instanceof BlogAuthor && $user instanceof Model ? $user : throw new AuthenticationException;
    }

    /**
     * The Post the request's required integer `id` names.
     *
     * @throws ValidationException
     */
    protected function requestedPost(Request $request): Post
    {
        $validated = $request->validate(['id' => ['required', 'integer']]);

        return $this->findPost((int) $validated['id']);
    }

    /**
     * The Post with this id. Deleted Posts are found too.
     *
     * @throws ValidationException
     */
    protected function findPost(int $id): Post
    {
        return Post::withTrashed()->find($id) ?? throw ValidationException::withMessages([
            'id' => "No Post has the id {$id}; find-posts finds Posts.",
        ]);
    }

    /**
     * One of the Post's Revisions, by its id.
     *
     * @throws ValidationException
     */
    protected function findRevision(Post $post, int $id): PostRevision
    {
        return $post->revisions()->find($id) ?? throw ValidationException::withMessages([
            'revision' => "'{$post->title}' has no Revision {$id}; find-post-revisions lists its Revisions.",
        ]);
    }

    /**
     * Writes other than restore-post refuse a deleted Post.
     *
     * @throws ValidationException
     */
    protected function ensureIsNotDeleted(Post $post): void
    {
        if ($post->trashed()) {
            throw ValidationException::withMessages(['post' => "'{$post->title}' is deleted; restore it first."]);
        }
    }

    /**
     * The Tag the request's required integer `id` names.
     *
     * @throws ValidationException
     */
    protected function requestedTag(Request $request): Tag
    {
        $validated = $request->validate(['id' => ['required', 'integer']]);

        return $this->findTag((int) $validated['id']);
    }

    /**
     * The Tag with this id. Deleted Tags are found too.
     *
     * @throws ValidationException
     */
    protected function findTag(int $id): Tag
    {
        return Tag::withTrashed()->find($id) ?? throw ValidationException::withMessages([
            'id' => "No Tag has the id {$id}; find-tags finds Tags.",
        ]);
    }

    /**
     * The input schema of the `id` that names a Post.
     *
     * @return array<string, mixed>
     */
    protected function postIdSchema(JsonSchema $schema, string $description = "The Post's id, from find-posts."): array
    {
        return ['id' => $schema->integer()->description($description)->required()];
    }

    /**
     * The input schema of the `id` that names a Tag.
     *
     * @return array<string, mixed>
     */
    protected function tagIdSchema(JsonSchema $schema, string $description = "The Tag's id, from find-tags."): array
    {
        return ['id' => $schema->integer()->description($description)->required()];
    }

    /**
     * What the Tag tools return about a Tag.
     *
     * @return array{id: int, name: string, slug: string, deleted: bool, posts: int, published_posts: int}
     */
    protected function tagDetails(Tag $tag): array
    {
        $tag->loadCount(['posts', 'publishedPosts']);

        return [
            'id' => $tag->id,
            'name' => $tag->name,
            'slug' => $tag->slug,
            'deleted' => $tag->trashed(),
            'posts' => (int) $tag->posts_count,
            'published_posts' => (int) $tag->published_posts_count,
        ];
    }

    /**
     * How many Published Posts show a Tag, as a clause for a summary.
     */
    protected function publishedPostsClause(int $publishedPosts): string
    {
        return $publishedPosts === 1 ? '1 Published Post shows it' : "{$publishedPosts} Published Posts show it";
    }

    /**
     * What every Tag write returns: the Tag, and the fields that changed.
     *
     * @return array<string, mixed>
     */
    protected function tagWriteOutputSchema(JsonSchema $schema): array
    {
        return [
            'tag' => $schema->object([
                'id' => $schema->integer()->required(),
                'name' => $schema->string()->required(),
                'slug' => $schema->string()->required(),
                'deleted' => $schema->boolean()->required(),
                'posts' => $schema->integer()->description('Posts with this Tag, whatever their status.')->required(),
                'published_posts' => $schema->integer()->description('Published Posts with this Tag. Readers see it on them only while it is not deleted.')->required(),
            ])->required(),
            'changed' => $schema->array()->items($schema->string())->required(),
        ];
    }

    /**
     * A moment in ISO 8601 with the Blog timezone's offset.
     */
    protected function isoDate(?CarbonInterface $moment): ?string
    {
        return BlogDate::local($moment)?->toIso8601String();
    }

    /**
     * The fields that identify a Post in any tool's output.
     *
     * @return array{id: int, title: string, slug: string, status: string, published_at: string|null, updated_at: string|null, deleted: bool, tags: list<string>}
     */
    protected function postSummary(Post $post): array
    {
        return [
            'id' => $post->id,
            'title' => $post->title,
            'slug' => $post->slug,
            'status' => $post->status->value,
            'published_at' => $this->isoDate($post->published_at),
            'updated_at' => $this->isoDate($post->updated_at),
            'deleted' => $post->trashed(),
            'tags' => array_values($post->tags->map(fn (Tag $tag): string => $tag->name)->all()),
        ];
    }

    /**
     * The output schema of {@see postSummary()}.
     *
     * @return array<string, mixed>
     */
    protected function postSummarySchema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->required(),
            'title' => $schema->string()->required(),
            'slug' => $schema->string()->required(),
            'status' => $schema->string()->enum(array_column(PostStatus::cases(), 'value'))->required(),
            'published_at' => $schema->string()->nullable()->description('ISO 8601, Blog timezone. Null for a Draft.')->required(),
            'updated_at' => $schema->string()->nullable()->required(),
            'deleted' => $schema->boolean()->required(),
            'tags' => $schema->array()->items($schema->string())->required(),
        ];
    }

    /**
     * Everything an Agent can read about a Post: what get-post returns, and
     * what each write returns as the updated Post.
     *
     * @return array<string, mixed>
     */
    protected function postDetails(Post $post): array
    {
        $post->load(['tags', 'featuredImage', 'author.authorProfile']);
        $renderer = app(PostMarkdownRenderer::class);
        $featuredImage = $post->featuredImage;

        return [
            ...$this->postSummary($post),
            'excerpt' => $post->excerpt,
            'body' => $post->body,
            'meta_description' => $post->meta_description,
            'canonical_url' => $post->canonical_url,
            'featured_image' => $featuredImage === null ? null : [
                'id' => $featuredImage->id,
                'url' => $featuredImage->url($featuredImage->defaultWidth()),
                'alt' => $post->featured_image_alt,
            ],
            'inline_images' => $renderer->inlineImages($post->body),
            'image_markers' => $renderer->imageMarkers($post->body),
            'public_url' => route('blog.show', $post->slug),
            'preview_link' => PreviewLink::shareableFor($post),
            'last_updated' => $this->isoDate($post->content_updated_at),
            'author' => $post->author->bylineName(),
            'publish_problems' => app(SavePost::class)->publishProblems($post),
        ];
    }

    /**
     * The output schema of {@see postDetails()}.
     *
     * @return array<string, mixed>
     */
    protected function postDetailsSchema(JsonSchema $schema): array
    {
        return [
            ...$this->postSummarySchema($schema),
            'excerpt' => $schema->string()->nullable()->required(),
            'body' => $schema->string()->description('Markdown.')->required(),
            'meta_description' => $schema->string()->nullable()->required(),
            'canonical_url' => $schema->string()->nullable()->required(),
            'featured_image' => $schema->object([
                'id' => $schema->integer()->required(),
                'url' => $schema->string()->required(),
                'alt' => $schema->string()->nullable()->required(),
            ])->nullable()->required(),
            'inline_images' => $schema->array()->items($schema->object([
                'url' => $schema->string()->required(),
                'alt' => $schema->string()->required(),
            ]))->required(),
            'image_markers' => $schema->array()->items($schema->object([
                'description' => $schema->string()->required(),
                'alt' => $schema->string()->required(),
            ]))->description('Where an image still needs to be made and uploaded.')->required(),
            'public_url' => $schema->string()->required(),
            'preview_link' => $schema->string()->nullable()->description('For a Draft or Scheduled Post, a link anyone can open without signing in. Null for a Published or deleted Post.')->required(),
            'last_updated' => $schema->string()->nullable()->description('When a Published Post last changed its content.')->required(),
            'author' => $schema->string()->description("The Author's display name.")->required(),
            'publish_problems' => $schema->array()->items($schema->object([
                'field' => $schema->string()->required(),
                'message' => $schema->string()->required(),
            ]))->description('Every problem that would block publishing; empty when it could be published.')->required(),
        ];
    }

    /**
     * What every write returns: the updated Post, and the fields that
     * changed, in the tool's field names.
     *
     * @return array<string, mixed>
     */
    protected function writeOutputSchema(JsonSchema $schema): array
    {
        return [
            'post' => $schema->object($this->postDetailsSchema($schema))->required(),
            'changed' => $schema->array()->items($schema->string())->required(),
        ];
    }

    /**
     * A one-line summary, then the same data as JSON text. Clients that only
     * read text content still see every field. Structured content stays for
     * clients that read it.
     *
     * @param  array<string, mixed>  $content
     *
     * @throws JsonException
     */
    protected function respond(string $summary, array $content): ResponseFactory
    {
        return Response::make([
            Response::text($summary),
            Response::text(json_encode($content, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)),
        ])->withStructuredContent($content);
    }

    /**
     * The server label, from `blog.mcp.server_label`, is part of every
     * description, so a client connected to more than one server can tell
     * which one a tool belongs to.
     */
    public function description(): string
    {
        $label = config('blog.mcp.server_label');

        return is_string($label) && $label !== ''
            ? parent::description().' Server: '.$label.'.'
            : parent::description();
    }

    /**
     * Run one write and hand it to the ToolCallRecorder: succeeded, or
     * refused with the reason. The write names its subject and fields on the
     * ToolCall as it learns them.
     *
     * @template TResult
     *
     * @param  Closure(ToolCall): TResult  $write
     * @return TResult
     *
     * @throws Throwable
     */
    protected function record(BlogAuthor&Model $actor, Closure $write): mixed
    {
        $call = new ToolCall($this->name());
        $recorder = app(ToolCallRecorder::class);

        try {
            $result = $write($call);
        } catch (ValidationException $exception) {
            $recorder->record($actor, $call, ValidationMessages::from($exception));

            throw $exception;
        } catch (AuthorizationException $exception) {
            $recorder->record($actor, $call, $exception->getMessage());

            throw $exception;
        } catch (Throwable $exception) {
            $recorder->record($actor, $call, 'Something went wrong; nothing was changed.');

            throw $exception;
        }

        $recorder->record($actor, $call, null);

        return $result;
    }

    /**
     * The fields update-draft and update-post accept, all optional. The
     * published date is refused: publishing goes through publish-post.
     *
     * @return array<string, mixed>
     */
    protected function updateRules(Post $post): array
    {
        return [
            'title' => ['sometimes', 'string'],
            'slug' => ['nullable', 'string'],
            'excerpt' => ['nullable', 'string'],
            'body' => ['sometimes', 'string', 'prohibits:body_edits'],
            'body_edits' => ['array'],
            'body_edits.*.find' => ['required', 'string'],
            'body_edits.*.replace' => ['present', 'nullable', 'string'],
            'meta_description' => ['nullable', 'string'],
            'canonical_url' => ['nullable', 'string'],
            'tags' => ['array'],
            'featured_image_id' => ['nullable', 'integer', Rule::exists(PostImage::class, 'id')->where('post_id', $post->id)],
            'featured_image_alt' => ['nullable', 'string'],
            'clear_featured_image' => ['boolean', 'prohibits:featured_image_id,featured_image_alt'],
            'published_at' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function updateMessages(): array
    {
        return [
            'body.prohibits' => 'Send body or body_edits, not both.',
            'featured_image_id.exists' => 'Choose an image already on this Post.',
            'clear_featured_image.prohibits' => 'Clear the Featured Image, or change it, not both.',
            'published_at.prohibited' => 'Use publish-post to change the published date.',
        ];
    }

    /**
     * Input validated by {@see updateRules()}, as changes for {@see SavePost}.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    protected function updateChanges(Post $post, array $validated): array
    {
        $changes = Arr::only($validated, ['title', 'slug', 'excerpt', 'body', 'meta_description', 'canonical_url', 'tags', 'featured_image_id', 'featured_image_alt']);

        if (isset($validated['body_edits'])) {
            $changes['body'] = $this->applyBodyEdits($post->body, $validated['body_edits']);
        }

        if ($validated['clear_featured_image'] ?? false) {
            $changes['featured_image_id'] = null;
            $changes['featured_image_alt'] = null;
        }

        return $changes;
    }

    /**
     * Each edit in turn, where each find must match exactly once in the body
     * as the edits before it left it.
     *
     * @param  list<array{find: string, replace: string|null}>  $edits
     *
     * @throws ValidationException
     */
    private function applyBodyEdits(string $body, array $edits): string
    {
        foreach ($edits as $index => $edit) {
            $matches = substr_count($body, $edit['find']);

            if ($matches !== 1) {
                throw ValidationException::withMessages([
                    "body_edits.{$index}.find" => sprintf(
                        'Body edit %d finds "%s" %s; it must match exactly once.',
                        $index + 1,
                        Str::limit($edit['find'], 80),
                        $matches === 0 ? 'nowhere' : "{$matches} times",
                    ),
                ]);
            }

            $body = Str::replaceFirst($edit['find'], $edit['replace'] ?? '', $body);
        }

        return $body;
    }

    /**
     * The input schema of {@see updateRules()}, without the `id`.
     *
     * @return array<string, mixed>
     */
    protected function updateSchema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string(),
            'slug' => $schema->string()->description('Lowercase words joined by hyphens. Empty to generate one from the title.'),
            'excerpt' => $schema->string()->description('The short summary shown in lists, up to 200 characters. Required to publish.'),
            'body' => $schema->string()->description('The whole Markdown body. Leave out when sending body_edits.'),
            'body_edits' => $schema->array()->items($schema->object([
                'find' => $schema->string()->description('Text that appears exactly once in the body.')->required(),
                'replace' => $schema->string()->description('What replaces it; empty to remove it.')->required(),
            ]))->description('Find-and-replace edits to the body, applied in order.'),
            'meta_description' => $schema->string()->description('For search results, up to 300 characters.'),
            'canonical_url' => $schema->string()->description('Where the Post was first published, if elsewhere.'),
            'tags' => $schema->array()->items($schema->string())->description('The full list of Tag names, replacing the current one. New names create Tags.'),
            'featured_image_id' => $schema->integer()->description('An image already on this Post, to make the Featured Image.'),
            'featured_image_alt' => $schema->string()->description("The Featured Image's alt text."),
            'clear_featured_image' => $schema->boolean()->description('Remove the Featured Image.'),
        ];
    }

    /**
     * The output schema of one Revision in {@see PostRevisionList::summaries()}.
     *
     * @return array<string, mixed>
     */
    protected function revisionSummarySchema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->required(),
            'created_at' => $schema->string()->nullable()->description('ISO 8601, Blog timezone.')->required(),
            'author' => $schema->string()->description('The display name of the Staff User who saved it.')->required(),
            'agent' => $schema->string()->nullable()->description('The Agent the save came through; null for a save in the dashboard.')->required(),
            'source' => $schema->string()->enum(array_column(RevisionSource::cases(), 'value'))->required(),
            'restored_from_revision_id' => $schema->integer()->nullable()->description('The Revision a restore put back.')->required(),
            'changed' => $schema->array()->items($schema->string())->description('The fields this save changed from the Revision before it.')->required(),
        ];
    }

    /**
     * {@see postSummary()} as an object, for lists of Posts.
     */
    protected function postObjectSchema(JsonSchema $schema): ObjectType
    {
        return $schema->object($this->postSummarySchema($schema));
    }
}
