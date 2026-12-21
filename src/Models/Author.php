<?php

namespace Alsbury\Blog\Models;

use Alsbury\Blog\Blog;
use Alsbury\Blog\Contracts\BlogAuthor;
use Alsbury\Blog\Database\Factories\AuthorFactory;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * The public profile of a User who writes Posts: byline name, job title,
 * bio, photo, and profile links.
 *
 * @property int $id
 * @property int $user_id
 * @property string $display_name
 * @property string|null $job_title
 * @property string|null $bio
 * @property string|null $photo_uuid
 * @property string|null $linkedin_url
 * @property string|null $website_url
 * @property string|null $github_url
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Model&BlogAuthor $user
 */
#[UseFactory(AuthorFactory::class)]
#[Fillable(['display_name', 'job_title', 'bio', 'linkedin_url', 'website_url', 'github_url'])]
class Author extends Model
{
    /** @use HasFactory<AuthorFactory> */
    use HasFactory;

    /**
     * The square widths each photo is stored at.
     *
     * @var list<int>
     */
    public const array PHOTO_WIDTHS = [96, 192, 384];

    /**
     * @return BelongsTo<Model&BlogAuthor, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(Blog::userModel());
    }

    public function photoDirectory(): ?string
    {
        return $this->photo_uuid === null ? null : "authors/{$this->photo_uuid}";
    }

    public function photoPath(int $width): ?string
    {
        $directory = $this->photoDirectory();

        return $directory === null ? null : "{$directory}/{$width}.webp";
    }

    public function photoUrl(int $width = 192): ?string
    {
        $path = $this->photoPath($width);

        return $path === null ? null : Storage::disk((string) config('blog.media.disk'))->url($path);
    }

    public function photoSrcset(): ?string
    {
        if ($this->photo_uuid === null) {
            return null;
        }

        return implode(', ', array_map(fn (int $width): string => "{$this->photoUrl($width)} {$width}w", self::PHOTO_WIDTHS));
    }

    public function deletePhotoFiles(): void
    {
        $directory = $this->photoDirectory();

        if ($directory !== null) {
            Storage::disk((string) config('blog.media.disk'))->deleteDirectory($directory);
        }
    }

    /**
     * The profile links that are set, labelled for display.
     *
     * @return list<array{label: string, url: string}>
     */
    public function links(): array
    {
        $links = [
            ['label' => 'LinkedIn', 'url' => $this->linkedin_url],
            ['label' => 'Website', 'url' => $this->website_url],
            ['label' => 'GitHub', 'url' => $this->github_url],
        ];

        return array_values(array_filter($links, fn (array $link): bool => $link['url'] !== null && $link['url'] !== ''));
    }
}
