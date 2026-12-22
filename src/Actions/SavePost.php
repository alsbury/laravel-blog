<?php

namespace Alsbury\Blog\Actions;

use Alsbury\Blog\Contracts\BlogAuthor;
use Alsbury\Blog\Enums\RevisionSource;
use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Models\PostImage;
use Alsbury\Blog\Models\PostRevision;
use Alsbury\Blog\Models\Tag;
use Alsbury\Blog\Support\PostMarkdownRenderer;
use Alsbury\Blog\Support\Slug;
use Carbon\CarbonImmutable;
use Closure;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator as ValidatorInstance;

/**
 * The only writer of Post content.
 */
class SavePost
{
    /**
     * The fields a Post stores as given, where null clears them.
     *
     * @var list<string>
     */
    private const array NULLABLE_FIELDS = ['excerpt', 'meta_description', 'canonical_url', 'featured_image_id', 'featured_image_alt', 'social_image_id', 'social_image_alt', 'published_at'];

    public function __construct(
        private SyncPostImages $syncPostImages,
        private PostMarkdownRenderer $renderer,
    ) {}

    /**
     * Create a Post, or update one, from partial changes: a key that is
     * absent leaves its field unchanged. The Post, its Tags, its images and,
     * when a snapshot field changed, a Revision are saved in one transaction.
     * The Revision is left on the Post as {@see Post::$recordedRevision}.
     *
     * @param  array{title?: string, slug?: string|null, excerpt?: string|null, body?: string|null, meta_description?: string|null, canonical_url?: string|null, featured?: bool|null, featured_image_id?: int|null, featured_image_alt?: string|null, social_image_id?: int|null, social_image_alt?: string|null, published_at?: CarbonImmutable|null, tags?: list<string>}  $changes
     *
     * @throws ValidationException
     */
    public function handle(
        Model&BlogAuthor $actor,
        ?Post $post,
        array $changes,
        RevisionSource $source = RevisionSource::Edited,
        ?PostRevision $restoredFrom = null,
        ?string $agentConnectionId = null,
    ): Post {
        $post ??= new Post(['body' => '']);
        $post->recordedRevision = null;
        $this->validate($post, $changes);

        $before = $post->exists ? PostRevision::snapshotOf($post) : null;

        $revision = DB::transaction(function () use ($actor, $post, $changes, $before, $source, $restoredFrom, $agentConnectionId): ?PostRevision {
            $post->fill($this->attributes($changes));

            if (! $post->exists || array_key_exists('slug', $changes)) {
                $post->slug = filled($changes['slug'] ?? null) ? $changes['slug'] : $this->generatedSlug($post);
            }

            if (! $post->exists) {
                $post->author()->associate($actor);
            }

            $post->save();

            if (array_key_exists('tags', $changes)) {
                $post->syncTagNames(array_map(fn (string $name): string => trim($name), $changes['tags']));
            }

            $this->syncPostImages->handle($post);

            $after = PostRevision::snapshotOf($post);

            if ($before !== null && PostRevision::changedFields($before, $after) === []) {
                return null;
            }

            return $post->revisions()->create([
                ...$after,
                'user_id' => $actor->getKey(),
                'agent_connection_id' => $agentConnectionId,
                'source' => $source,
                'restored_from_revision_id' => $restoredFrom?->id,
            ]);
        });

        $post->recordedRevision = $revision;

        return $post;
    }

    /**
     * @param  array<string, mixed>  $changes
     *
     * @throws ValidationException
     */
    private function validate(Post $post, array $changes): void
    {
        $postId = $post->exists ? $post->id : null;
        $whenPresent = $post->exists ? ['sometimes'] : [];

        Validator::make($changes, [
            'title' => [...$whenPresent, 'required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                'regex:'.Slug::PATTERN,
                Rule::unique(Post::class, 'slug')->ignore($postId),
            ],
            'excerpt' => ['nullable', 'string', 'max:200'],
            'body' => [
                'nullable',
                'string',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $notUploaded = $this->renderer->imageUrlsNotUploaded((string) $value);

                    if ($notUploaded !== []) {
                        $fail("Inline images must be uploaded to the Blog: {$notUploaded[0]}");
                    }

                    foreach ($this->renderer->videoBlockProblems((string) $value) as $problem) {
                        $fail($problem);
                    }

                    foreach ($this->renderer->galleryBlockProblems((string) $value) as $problem) {
                        $fail($problem);
                    }

                    foreach ($this->renderer->imageBlockProblems((string) $value) as $problem) {
                        $fail($problem);
                    }

                    foreach ($this->renderer->htmlEmbedProblems((string) $value) as $problem) {
                        $fail($problem);
                    }
                },
            ],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'canonical_url' => ['nullable', 'url:http,https', 'max:255'],
            'featured' => ['sometimes', 'nullable', 'boolean'],
            'published_at' => [
                'nullable',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! $value instanceof DateTimeInterface) {
                        $fail('The publish date must be a date.');
                    }
                },
            ],
            'featured_image_id' => [
                'nullable',
                'integer',
                Rule::exists(PostImage::class, 'id')->where(fn (QueryBuilder $query) => $query
                    ->whereNull('post_id')
                    ->when($postId, fn (QueryBuilder $query, int $id) => $query->orWhere('post_id', $id))),
            ],
            'featured_image_alt' => ['nullable', 'string', 'max:420'],
            'social_image_id' => [
                'nullable',
                'integer',
                Rule::exists(PostImage::class, 'id')->where(fn (QueryBuilder $query) => $query
                    ->whereNull('post_id')
                    ->when($postId, fn (QueryBuilder $query, int $id) => $query->orWhere('post_id', $id))),
            ],
            'social_image_alt' => ['nullable', 'string', 'max:420'],
            'tags' => ['array', 'max:20'],
            'tags.*' => [
                'required',
                'string',
                'max:'.Tag::MAX_NAME_LENGTH,
                'distinct:ignore_case',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $deleted = Tag::onlyTrashed()->named((string) $value)->first();

                    if ($deleted !== null) {
                        $fail("Tag '{$deleted->name}' is deleted. Restore it first.");
                    }
                },
            ],
        ], [
            'slug.regex' => Slug::FORMAT_MESSAGE,
            'featured_image_id.exists' => 'Choose an image uploaded for this Post.',
            'social_image_id.exists' => 'Choose an image uploaded for this Post.',
        ])->after(fn (ValidatorInstance $validator) => $this->checkPublishRules($validator, $post, $changes))->validate();
    }

    /**
     * Every problem that would block publishing the Post as it is now.
     *
     * @return list<array{field: string, message: string}>
     */
    public function publishProblems(Post $post): array
    {
        $problems = $this->publishRuleFailures(fn (string $field): mixed => $post->getAttribute($field), checkImages: true);

        return array_map(fn (string $field, string $message): array => ['field' => $field, 'message' => $message], array_keys($problems), $problems);
    }

    /**
     * The publish rules, checked on the Post these changes would produce
     * whenever it would be Scheduled or Published. The image rules wait
     * until the other fields are valid.
     *
     * @param  array<string, mixed>  $changes
     */
    private function checkPublishRules(ValidatorInstance $validator, Post $post, array $changes): void
    {
        $resulting = fn (string $field): mixed => array_key_exists($field, $changes) ? $changes[$field] : $post->getAttribute($field);

        if ($resulting('published_at') === null) {
            return;
        }

        foreach ($this->publishRuleFailures($resulting, checkImages: $validator->errors()->isEmpty()) as $field => $message) {
            $validator->errors()->add($field, $message);
        }
    }

    /**
     * The publish rules a Post's fields fail, keyed by field.
     *
     * @param  Closure(string): mixed  $valueOf
     * @return array<string, string>
     */
    private function publishRuleFailures(Closure $valueOf, bool $checkImages): array
    {
        $failures = [];

        if (blank($valueOf('excerpt'))) {
            $failures['excerpt'] = 'An Excerpt is required to publish.';
        }

        if (! $checkImages) {
            return $failures;
        }

        if ($valueOf('featured_image_id') !== null && trim((string) $valueOf('featured_image_alt')) === '') {
            $failures['featured_image_alt'] = 'Featured image alt text is required to publish.';
        }

        if ($valueOf('social_image_id') !== null && trim((string) $valueOf('social_image_alt')) === '') {
            $failures['social_image_alt'] = 'Social image alt text is required to publish.';
        }

        $missing = $this->renderer->countImagesMissingAlt((string) $valueOf('body'));

        if ($missing > 0) {
            $failures['body'] = $missing === 1
                ? '1 inline image is missing alt text.'
                : "{$missing} inline images are missing alt text.";
        }

        return $failures;
    }

    /**
     * The given changes in the shape the Post stores them.
     *
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function attributes(array $changes): array
    {
        $attributes = [];

        if (array_key_exists('title', $changes)) {
            $attributes['title'] = $changes['title'];
        }

        if (array_key_exists('body', $changes)) {
            $attributes['body'] = $changes['body'] ?? '';
        }

        if (array_key_exists('featured', $changes)) {
            $attributes['featured'] = (bool) $changes['featured'];
        }

        foreach (self::NULLABLE_FIELDS as $field) {
            if (array_key_exists($field, $changes)) {
                $attributes[$field] = $changes[$field];
            }
        }

        if (isset($attributes['published_at'])) {
            $attributes['published_at'] = CarbonImmutable::instance($attributes['published_at'])->utc();
        }

        return $attributes;
    }

    /**
     * A Slug from the title that no other Post, trashed or not, holds. A Post
     * may keep its own Slug, so it never collides with itself.
     */
    private function generatedSlug(Post $post): string
    {
        return Slug::unique(
            $post->title,
            'post',
            fn (string $slug): bool => Post::withTrashed()
                ->where('slug', $slug)
                ->when($post->exists, fn (Builder $query) => $query->whereKeyNot($post->id))
                ->exists(),
        );
    }
}
