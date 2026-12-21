<?php

namespace Alsbury\Blog\Actions;

use Alsbury\Blog\Enums\PostImagePurpose;
use Alsbury\Blog\Models\PostImage;
use finfo;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Image;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Turns a browser upload in the bucket into a set of resized Post image
 * variants: checks the real file, orients it, writes each width no wider
 * than the original, and removes the upload.
 */
class ProcessPostImage
{
    public function handle(string $key, PostImagePurpose $purpose): PostImage
    {
        $disk = Storage::disk((string) config('blog.media.disk'));

        if (! $disk->exists($key)) {
            $this->reject($disk, null, 'The upload could not be found. Please try again.');
        }

        if ($disk->size($key) > (int) config('blog.media.max_bytes')) {
            $this->reject($disk, $key, 'Images must be 20 MB or smaller.');
        }

        $bytes = (string) $disk->get($key);
        $mimeType = (string) (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);

        if (! array_key_exists($mimeType, config()->array('blog.media.types'))) {
            $this->reject($disk, $key, 'Upload a JPEG, PNG, or WebP image.');
        }

        $size = getimagesizefromstring($bytes);

        if ($size === false || (int) config('blog.media.max_pixels') < $size[0] * $size[1]) {
            $this->reject($disk, $key, 'Images must be 25 megapixels or smaller.');
        }

        $oriented = Image::fromBytes($bytes)->orient()->quality($this->quality());
        $originalWidth = $oriented->width();

        if (in_array($purpose, [PostImagePurpose::Featured, PostImagePurpose::Social], true) && $originalWidth < (int) config('blog.media.featured_min_width')) {
            $kind = $purpose === PostImagePurpose::Social ? 'social' : 'featured';
            $this->reject($disk, $key, 'A '.$kind.' image must be at least '.config('blog.media.featured_min_width').' px wide.');
        }

        $widths = $this->widthsFor(max(1, $originalWidth));
        $image = new PostImage([
            'uuid' => (string) Str::uuid(),
            'mime_type' => $mimeType,
            'widths' => $widths,
        ]);

        $master = Image::fromBytes($oriented->scale(width: max($widths))->toBytes());
        [$image->width, $image->height] = $master->dimensions();

        foreach ($widths as $width) {
            $variant = $width === $image->width ? $master : $master->scale(width: $width);
            $disk->put($image->path($width), $variant->quality($this->quality())->toBytes());
        }

        $disk->delete($key);
        $image->save();

        return $image;
    }

    /**
     * Every configured width no wider than the original, or the original
     * width alone when it is narrower than all of them.
     *
     * @param  int<1, max>  $originalWidth
     * @return non-empty-list<int<1, max>>
     */
    private function widthsFor(int $originalWidth): array
    {
        $widths = [];

        foreach (config()->array('blog.media.widths') as $width) {
            $width = (int) $width;

            if ($width >= 1 && $width <= $originalWidth) {
                $widths[] = $width;
            }
        }

        return $widths === [] ? [$originalWidth] : $widths;
    }

    /**
     * @return int<1, 100>
     */
    private function quality(): int
    {
        return max(1, min(100, (int) config('blog.media.quality')));
    }

    private function reject(Filesystem $disk, ?string $key, string $message): never
    {
        if ($key !== null) {
            $disk->delete($key);
        }

        throw ValidationException::withMessages(['key' => $message]);
    }
}
