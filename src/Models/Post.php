<?php

namespace Alsbury\Blog\Models;

use Alsbury\Blog\Blog;
use Alsbury\Blog\Contracts\BlogAuthor;
use Alsbury\Blog\Database\Factories\PostFactory;
use Alsbury\Blog\Enums\PostStatus;
use Alsbury\Blog\Policies\PostPolicy;
use Alsbury\Blog\Support\PostMarkdownRenderer;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $id
 * @property int $user_id
 * @property string $title
 * @property string $slug
 * @property string|null $excerpt
 * @property string $body
 * @property string|null $meta_description
 * @property string|null $canonical_url
 * @property bool|null $featured
 * @property int|null $featured_image_id
 * @property string|null $featured_image_alt
 * @property int|null $social_image_id
 * @property string|null $social_image_alt
 * @property CarbonImmutable|null $published_at
 * @property CarbonImmutable|null $content_updated_at
 * @property CarbonImmutable|null $deleted_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read PostStatus $status
 * @property-read Model&BlogAuthor $author
 * @property-read PostImage|null $featuredImage
 * @property-read PostImage|null $socialImage
 * @property-read Collection<int, Tag> $tags
 * @property-read Collection<int, PostRevision> $revisions
 */
#[UseFactory(PostFactory::class)]
#[UsePolicy(PostPolicy::class)]
#[Fillable(['title', 'slug', 'excerpt', 'body', 'meta_description', 'canonical_url', 'featured', 'featured_image_id', 'featured_image_alt', 'social_image_id', 'social_image_alt', 'published_at'])]
class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory, SoftDeletes;

    public const int WORDS_PER_MINUTE = 200;

    /**
     * The fields whose change on a Published Post counts as Last Updated.
     *
     * @var list<string>
     */
    public const array CONTENT_FIELDS = ['title', 'body', 'excerpt'];

    /**
     * The Revision the latest save through SavePost recorded on this
     * instance, or null when that save changed no snapshot field.
     */
    public ?PostRevision $recordedRevision = null;

    protected static function booted(): void
    {
        static::saving(function (Post $post): void {
            $wasPublished = $post->exists
                && PostStatus::fromPublishedAt($post->getOriginal('published_at')) === PostStatus::Published;

            if ($post->published_at === null) {
                $post->content_updated_at = null;
            } elseif ($wasPublished && $post->isDirty(self::CONTENT_FIELDS)) {
                $post->content_updated_at = now();
            }

            if ($wasPublished && $post->isDirty('slug')) {
                PostSlugRedirect::updateOrCreate(
                    ['old_slug' => $post->getOriginal('slug')],
                    ['post_id' => $post->id],
                );
            }
        });

        static::saved(function (Post $post): void {
            PostSlugRedirect::where('old_slug', $post->slug)->delete();
        });

        static::restoring(function (Post $post): void {
            $post->published_at = null;
        });

        static::forceDeleting(function (Post $post): void {
            $post->images()->each(fn (PostImage $image) => $image->deleteWithFiles());
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'featured' => 'boolean',
            'published_at' => 'datetime',
            'content_updated_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Model&BlogAuthor, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(Blog::userModel(), 'user_id');
    }

    /**
     * The Post's Tags, always in name order.
     *
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->orderBy('name');
    }

    /**
     * Attach exactly these Tags, matching existing ones by name regardless of
     * case and creating the rest. Deleted Tags stay attached until they are
     * deleted permanently.
     *
     * @param  list<string>  $names
     */
    public function syncTagNames(array $names): void
    {
        $this->tags()->sync([
            ...array_map(fn (string $name): int => Tag::findOrCreateByName($name)->id, $names),
            ...$this->tags()->onlyTrashed()->pluck('tags.id')->all(),
        ]);
    }

    /**
     * @return BelongsTo<PostImage, $this>
     */
    public function featuredImage(): BelongsTo
    {
        return $this->belongsTo(PostImage::class, 'featured_image_id');
    }

    /**
     * The image used for Open Graph and BlogPosting when set, in place of
     * the Featured Image.
     *
     * @return BelongsTo<PostImage, $this>
     */
    public function socialImage(): BelongsTo
    {
        return $this->belongsTo(PostImage::class, 'social_image_id');
    }

    /**
     * @return HasMany<PostImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(PostImage::class);
    }

    /**
     * @return HasMany<PostRevision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(PostRevision::class);
    }

    /**
     * @return HasMany<PostSlugRedirect, $this>
     */
    public function slugRedirects(): HasMany
    {
        return $this->hasMany(PostSlugRedirect::class);
    }

    /**
     * @param  Builder<Post>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    /**
     * @param  Builder<Post>  $query
     */
    #[Scope]
    protected function scheduled(Builder $query): void
    {
        $query->where('published_at', '>', now());
    }

    /**
     * @param  Builder<Post>  $query
     */
    #[Scope]
    protected function draft(Builder $query): void
    {
        $query->whereNull('published_at');
    }

    /**
     * @param  Builder<Post>  $query
     */
    #[Scope]
    protected function newestPublishedFirst(Builder $query): void
    {
        $query->orderByDesc('published_at')->orderByDesc('id');
    }

    /**
     * @param  Builder<Post>  $query
     */
    #[Scope]
    protected function featured(Builder $query): void
    {
        $query->where('featured', true);
    }

    /**
     * The most recently published Post marked featured, or null when none is.
     */
    public static function latestFeatured(): ?self
    {
        return static::query()
            ->published()
            ->featured()
            ->newestPublishedFirst()
            ->first();
    }

    /**
     * Drafts first, then by published date, newest first: the order of the
     * dashboard Posts list.
     *
     * @param  Builder<Post>  $query
     */
    #[Scope]
    protected function draftsThenNewest(Builder $query): void
    {
        $query->orderByRaw('published_at is null desc')
            ->orderByDesc('published_at')
            ->orderByDesc('updated_at')
            ->orderByDesc('id');
    }

    /**
     * Posts whose title contains the term. Wildcards in the term match
     * literally.
     *
     * @param  Builder<Post>  $query
     */
    #[Scope]
    protected function titleContains(Builder $query, string $term): void
    {
        $query->whereLike('title', '%'.addcslashes($term, '%_\\').'%');
    }

    /**
     * A case-insensitive substring match over title, Excerpt, body, Slug, and
     * Tag names. Wildcards in the term match literally. Portable across SQLite
     * and MySQL, so no full-text index is involved.
     *
     * @param  Builder<Post>  $query
     */
    #[Scope]
    protected function matchingSearch(Builder $query, string $term): void
    {
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';
        $like = "like ? escape '!'";

        $query->where(function (Builder $query) use ($pattern, $like): void {
            $query->whereRaw("title {$like}", [$pattern])
                ->orWhereRaw("excerpt {$like}", [$pattern])
                ->orWhereRaw("body {$like}", [$pattern])
                ->orWhereRaw("slug {$like}", [$pattern])
                ->orWhereHas('tags', fn (Builder $tags) => $tags->whereRaw("name {$like}", [$pattern]));
        });
    }

    /**
     * @return Attribute<PostStatus, never>
     */
    protected function status(): Attribute
    {
        return Attribute::get(fn (): PostStatus => PostStatus::fromPublishedAt($this->published_at))->withoutObjectCaching();
    }

    public function readingTimeInMinutes(): int
    {
        $words = preg_split('/\s+/u', trim(strip_tags($this->body)), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return max(1, (int) ceil(count($words) / self::WORDS_PER_MINUTE));
    }

    /**
     * The body rendered to safe HTML, cached until the Post next changes.
     */
    public function renderedBody(): string
    {
        return Cache::remember(
            "posts.{$this->id}.html.".($this->updated_at?->getTimestamp() ?? 0),
            now()->addWeek(),
            fn (): string => app(PostMarkdownRenderer::class)->render($this->body),
        );
    }
}
