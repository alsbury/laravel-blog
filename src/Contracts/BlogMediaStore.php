<?php

namespace Alsbury\Blog\Contracts;

use Alsbury\Blog\Support\PresignedUpload;

/**
 * Where Post images are uploaded directly from the browser.
 */
interface BlogMediaStore
{
    public function presignedPutUrl(string $key, string $contentType): PresignedUpload;
}
