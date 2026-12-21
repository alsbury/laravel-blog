<?php

namespace Alsbury\Blog\Http\Controllers\Dashboard;

use Alsbury\Blog\Http\Requests\PreviewPostRequest;
use Alsbury\Blog\Support\PostMarkdownRenderer;
use Illuminate\Http\JsonResponse;

class PostPreviewController
{
    public function __invoke(PreviewPostRequest $request, PostMarkdownRenderer $renderer): JsonResponse
    {
        $body = (string) $request->validated('body', '');

        return response()->json([
            'html' => $renderer->render($body),
            'imagesMissingAlt' => $renderer->countImagesMissingAlt($body),
            'imageMarkers' => count($renderer->imageMarkers($body)),
        ]);
    }
}
