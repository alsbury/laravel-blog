<?php

namespace Alsbury\Blog\Actions;

use Alsbury\Blog\Models\Author;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Image;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Replaces an Author's photo: orients the upload, crops it square, writes a
 * WebP at each photo width, then deletes the previous photo's files.
 */
class StoreAuthorPhoto
{
    public function handle(Author $author, UploadedFile $file): void
    {
        $disk = Storage::disk((string) config('blog.media.disk'));
        $largest = max(Author::PHOTO_WIDTHS);
        $quality = max(1, min(100, (int) config('blog.media.quality')));

        $square = Image::fromUpload($file)->orient()->cover($largest, $largest)->toWebp()->quality($quality)->toBytes();

        $previousDirectory = $author->photoDirectory();
        $author->photo_uuid = (string) Str::uuid();

        foreach (Author::PHOTO_WIDTHS as $width) {
            $variant = $width === $largest ? $square : Image::fromBytes($square)->scale(width: $width)->toWebp()->quality($quality)->toBytes();
            $disk->put((string) $author->photoPath($width), $variant);
        }

        $author->save();

        if ($previousDirectory !== null) {
            $disk->deleteDirectory($previousDirectory);
        }
    }
}
