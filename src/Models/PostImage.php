<?php

namespace Alsbury\Blog\Models;

use Alsbury\Blog\Database\Factories\PostImageFactory;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * An uploaded Post image and the widths stored for it. Holds file facts
 * only; inline alt text lives in the Post's Markdown.
 *
 * @property int $id
 * @property string $uuid
 * @property int|null $post_id
 * @property string $mime_type
 * @property int $width Width of the widest stored variant.
 * @property int $height Height of the widest stored variant.
 * @property list<int> $widths
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Post|null $post
 */
#[UseFactory(PostImageFactory::class)]
#[Fillable(['uuid', 'post_id', 'mime_type', 'width', 'height', 'widths'])]
class PostImage extends Model
{
    /** @use HasFactory<PostImageFactory> */
    use HasFactory;

    /**
     * The path of an uploaded image variant, on whatever host serves it.
     */
    public const string PATH_PATTERN = '#/blog/([0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12})/\d+\.(?:jpg|png|webp)$#';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'widths' => 'array',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Post, $this>
     */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public static function extensionFor(string $mimeType): string
    {
        return match ($mimeType) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };
    }

    /**
     * The upload a URL names by its path, whatever its host.
     */
    public static function uuidFromUrl(string $url): ?string
    {
        $path = parse_url($url, PHP_URL_PATH);

        return is_string($path) && preg_match(self::PATH_PATTERN, $path, $matches) === 1 ? $matches[1] : null;
    }

    public function extension(): string
    {
        return self::extensionFor($this->mime_type);
    }

    public function directory(): string
    {
        return "blog/{$this->uuid}";
    }

    public function path(int $width): string
    {
        return "{$this->directory()}/{$width}.{$this->extension()}";
    }

    public function url(?int $width = null): string
    {
        return Storage::disk((string) config('blog.media.disk'))->url($this->path($width ?? $this->width));
    }

    /**
     * The width served by default: the configured default, or the widest
     * variant below it when the image is smaller.
     */
    public function defaultWidth(): int
    {
        $default = (int) config('blog.media.default_width');
        $fitting = array_filter($this->widths, fn (int $width): bool => $width <= $default);

        return $fitting === [] ? ($this->widths[0] ?? $this->width) : max($fitting);
    }

    public function srcset(): string
    {
        return implode(', ', array_map(fn (int $width): string => "{$this->url($width)} {$width}w", $this->widths));
    }

    public function deleteWithFiles(): void
    {
        Storage::disk((string) config('blog.media.disk'))->deleteDirectory($this->directory());

        $this->delete();
    }
}
