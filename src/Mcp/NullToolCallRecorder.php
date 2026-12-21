<?php

namespace Alsbury\Blog\Mcp;

use Alsbury\Blog\Contracts\BlogAuthor;
use Alsbury\Blog\Contracts\ToolCallRecorder;
use Illuminate\Database\Eloquent\Model;

/**
 * Records nothing. Bind your own ToolCallRecorder to keep a log.
 */
class NullToolCallRecorder implements ToolCallRecorder
{
    /**
     * @param  BlogAuthor&Model  $actor
     */
    public function record(BlogAuthor $actor, ToolCall $call, ?string $reason): void {}
}
