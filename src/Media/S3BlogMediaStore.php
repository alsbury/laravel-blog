<?php

namespace Alsbury\Blog\Media;

use Alsbury\Blog\Contracts\BlogMediaStore;
use Alsbury\Blog\Support\PresignedUpload;
use Aws\S3\S3Client;

/**
 * Presigns browser uploads to the S3-compatible bucket behind the disk that
 * `blog.media.disk` names, such as Cloudflare R2. Presigned URLs use the S3
 * API endpoint, not a custom domain, and bind the content type but not the
 * size.
 */
class S3BlogMediaStore implements BlogMediaStore
{
    public function presignedPutUrl(string $key, string $contentType): PresignedUpload
    {
        $disk = 'filesystems.disks.'.config('blog.media.disk');

        $client = new S3Client([
            'version' => 'latest',
            'region' => (string) config($disk.'.region', 'auto'),
            'endpoint' => (string) config($disk.'.endpoint'),
            'use_path_style_endpoint' => true,
            'credentials' => [
                'key' => (string) config($disk.'.key'),
                'secret' => (string) config($disk.'.secret'),
            ],
        ]);

        $command = $client->getCommand('PutObject', [
            'Bucket' => (string) config($disk.'.bucket'),
            'Key' => $key,
            'ContentType' => $contentType,
        ]);

        $request = $client->createPresignedRequest($command, (string) config('blog.media.url_expires'));

        return new PresignedUpload(
            url: (string) $request->getUri(),
            key: $key,
            headers: ['Content-Type' => $contentType],
        );
    }
}
