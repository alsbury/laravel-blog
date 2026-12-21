<?php

namespace Alsbury\Blog\Models;

use Alsbury\Blog\Blog;
use Alsbury\Blog\Contracts\BlogAuthor;
use Alsbury\Blog\Database\Factories\PostRevisionFactory;
use Alsbury\Blog\Enums\RevisionSource;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Passport\Client;

/**
 * A full snapshot of a Post's content after one save that changed it.
 *
 * @property int $id
 * @property int $post_id
 * @property int $user_id
 * @property string|null $agent_connection_id
 * @property RevisionSource $source
 * @property int|null $restored_from_revision_id
 * @property string $title
 * @property string $slug
 * @property string|null $excerpt
 * @property string $body
 * @property string|null $meta_description
 * @property string|null $canonical_url
 * @property int|null $featured_image_id
 * @property string|null $featured_image_alt
 * @property int|null $social_image_id
 * @property string|null $social_image_alt
 * @property list<string> $tags
 * @property CarbonImmutable|null $created_at
 * @property-read Post $post
 * @property-read Model&BlogAuthor $user
 * @property-read Client|null $agentConnection
 * @property-read PostRevision|null $restoredFrom
 */
#[UseFactory(PostRevisionFactory::class)]
#[Fillable(['post_id', 'user_id', 'agent_connection_id', 'source', 'restored_from_revision_id', 'title', 'slug', 'excerpt', 'body', 'meta_description', 'canonical_url', 'featured_image_id', 'featured_image_alt', 'social_image_id', 'social_image_alt', 'tags'])]
class PostRevision extends Model
{
    /** @use HasFactory<PostRevisionFactory> */
    use HasFactory;

    public const null UPDATED_AT = null;

    /**
     * The Post fields a Revision snapshots, in the order the editor shows them.
     *
     * @var list<string>
     */
    public const array SNAPSHOT_FIELDS = ['title', 'slug', 'excerpt', 'body', 'meta_description', 'canonical_url', 'featured_image_id', 'featured_image_alt', 'social_image_id', 'social_image_alt', 'tags'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source' => RevisionSource::class,
            'tags' => 'array',
            'featured_image_id' => 'integer',
            'social_image_id' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Post, $this>
     */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class)->withTrashed();
    }

    /**
     * The Staff User who saved it.
     *
     * @return BelongsTo<Model&BlogAuthor, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(Blog::userModel());
    }

    /**
     * The Agent Connection the save came through, while it is still connected.
     *
     * @return BelongsTo<Client, $this>
     */
    public function agentConnection(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'agent_connection_id');
    }

    /**
     * @return BelongsTo<PostRevision, $this>
     */
    public function restoredFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'restored_from_revision_id');
    }

    /**
     * A Post's content as a Revision would snapshot it now.
     *
     * @return array{title: string, slug: string, excerpt: string|null, body: string, meta_description: string|null, canonical_url: string|null, featured_image_id: int|null, featured_image_alt: string|null, social_image_id: int|null, social_image_alt: string|null, tags: list<string>}
     */
    public static function snapshotOf(Post $post): array
    {
        return [
            'title' => $post->title,
            'slug' => $post->slug,
            'excerpt' => $post->excerpt,
            'body' => $post->body,
            'meta_description' => $post->meta_description,
            'canonical_url' => $post->canonical_url,
            'featured_image_id' => $post->featured_image_id,
            'featured_image_alt' => $post->featured_image_alt,
            'social_image_id' => $post->social_image_id,
            'social_image_alt' => $post->social_image_alt,
            'tags' => array_values($post->tags()->pluck('name')->all()),
        ];
    }

    /**
     * This Revision's snapshot.
     *
     * @return array{title: string, slug: string, excerpt: string|null, body: string, meta_description: string|null, canonical_url: string|null, featured_image_id: int|null, featured_image_alt: string|null, social_image_id: int|null, social_image_alt: string|null, tags: list<string>}
     */
    public function snapshot(): array
    {
        return [
            'title' => $this->title,
            'slug' => $this->slug,
            'excerpt' => $this->excerpt,
            'body' => $this->body,
            'meta_description' => $this->meta_description,
            'canonical_url' => $this->canonical_url,
            'featured_image_id' => $this->featured_image_id,
            'featured_image_alt' => $this->featured_image_alt,
            'social_image_id' => $this->social_image_id,
            'social_image_alt' => $this->social_image_alt,
            'tags' => $this->tags,
        ];
    }

    /**
     * The snapshot fields whose value differs between two snapshots.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return list<string>
     */
    public static function changedFields(array $before, array $after): array
    {
        return array_values(array_filter(self::SNAPSHOT_FIELDS, fn (string $field): bool => ($before[$field] ?? null) !== ($after[$field] ?? null)));
    }
}
