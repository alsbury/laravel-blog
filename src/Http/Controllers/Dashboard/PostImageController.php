<?php

namespace Alsbury\Blog\Http\Controllers\Dashboard;

use Alsbury\Blog\Actions\ProcessPostImage;
use Alsbury\Blog\Contracts\BlogMediaStore;
use Alsbury\Blog\Http\Requests\CompletePostImageRequest;
use Alsbury\Blog\Http\Requests\PresignPostImageRequest;
use Alsbury\Blog\Models\PostImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class PostImageController
{
    public function presign(PresignPostImageRequest $request, BlogMediaStore $store): JsonResponse
    {
        $contentType = $request->string('content_type')->toString();
        $key = config('blog.media.upload_prefix').'/'.Str::uuid().'.'.PostImage::extensionFor($contentType);

        $upload = $store->presignedPutUrl($key, $contentType);

        return response()->json([
            'url' => $upload->url,
            'key' => $upload->key,
            'headers' => $upload->headers,
            'method' => $upload->method,
        ]);
    }

    public function complete(CompletePostImageRequest $request, ProcessPostImage $process): JsonResponse
    {
        $image = $process->handle($request->string('key')->toString(), $request->purpose());

        return response()->json([
            'id' => $image->id,
            'uuid' => $image->uuid,
            'url' => $image->url(),
            'width' => $image->width,
            'height' => $image->height,
        ]);
    }
}
