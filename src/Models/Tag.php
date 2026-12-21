<?php

namespace Alsbury\Blog\Models;

use Alsbury\Blog\Database\Factories\TagFactory;
use Alsbury\Blog\Policies\TagPolicy;
use Alsbury\Blog\Support\Slug;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 * @property-read Collection<int, Post> $posts
 * @property-read int|null $posts_count
 * @property-read int|null $published_posts_count
 */
#[UseFactory(TagFactory::class)]
#[UsePolicy(TagPolicy::class)]
#[Fillable(['name', 'slug'])]
class Tag extends Model
{
    /** @use HasFactory<TagFactory> */
    use HasFactory, SoftDeletes;

    public const int MAX_NAME_LENGTH = 50;

    /**
     * @return BelongsToMany<Post, $this>
     */
    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class);
    }

    /**
     * @return BelongsToMany<Post, $this>
     */
    public function publishedPosts(): BelongsToMany
    {
        return $this->posts()->published();
    }

    /**
     * @param  Builder<Tag>  $query
     */
    #[Scope]
    protected function named(Builder $query, string $name): void
    {
        $query->whereRaw('lower(name) = ?', [Str::lower(trim($name))]);
    }

    /**
     * Tags with at least one Published Post.
     *
     * @param  Builder<Tag>  $query
     */
    #[Scope]
    protected function withPublishedPosts(Builder $query): void
    {
        $posts = $this->posts();

        $query->whereIn($this->getQualifiedKeyName(), DB::table($posts->getTable())
            ->select($posts->getForeignPivotKeyName())
            ->whereIn($posts->getRelatedPivotKeyName(), Post::query()->published()->select((new Post)->getKeyName())));
    }

    /**
     * The Tag with this name, deleted or not, or a new one. Names and Slugs
     * stay unique across deleted Tags.
     */
    public static function findOrCreateByName(string $name): self
    {
        $name = trim($name);

        return self::withTrashed()->named($name)->first()
            ?? self::create(['name' => $name, 'slug' => Slug::unique($name, 'tag', fn (string $slug): bool => self::withTrashed()->where('slug', $slug)->exists())]);
    }
}
