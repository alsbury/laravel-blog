<?php

namespace Alsbury\Blog\Console;

use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Models\PostImage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('blog:prune-images')]
#[Description('Delete Post images never saved with a Post and uploads never completed, once they are a day old')]
class PrunePostImagesCommand extends Command
{
    private const int GRACE_HOURS = 24;

    public function handle(): int
    {
        $cutoff = now()->subHours(self::GRACE_HOURS);
        $images = 0;

        PostImage::query()
            ->whereNull('post_id')
            ->where('created_at', '<', $cutoff)
            ->whereNotIn('id', Post::withTrashed()->whereNotNull('featured_image_id')->select('featured_image_id'))
            ->whereNotIn('id', Post::withTrashed()->whereNotNull('social_image_id')->select('social_image_id'))
            ->eachById(function (PostImage $image) use (&$images): void {
                $image->deleteWithFiles();
                $images++;
            });

        $disk = Storage::disk((string) config('blog.media.disk'));
        $uploads = 0;

        foreach ($disk->files((string) config('blog.media.upload_prefix')) as $path) {
            if ($disk->lastModified($path) < $cutoff->getTimestamp()) {
                $disk->delete($path);
                $uploads++;
            }
        }

        $this->info("Pruned {$images} unused images and {$uploads} abandoned uploads.");

        return self::SUCCESS;
    }
}
