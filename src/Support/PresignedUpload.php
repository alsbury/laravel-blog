<?php

namespace Alsbury\Blog\Support;

readonly class PresignedUpload
{
    /**
     * @param  array<string, string>  $headers
     */
    public function __construct(
        public string $url,
        public string $key,
        public array $headers,
        public string $method = 'PUT',
    ) {}
}
