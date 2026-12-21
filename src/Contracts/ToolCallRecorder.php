<?php

namespace Alsbury\Blog\Contracts;

use Alsbury\Blog\Mcp\ToolCall;
use Illuminate\Database\Eloquent\Model;

/**
 * Records each write an MCP tool makes or is refused, for example in an
 * activity log the Author can review. The default records nothing.
 */
interface ToolCallRecorder
{
    /**
     * @param  BlogAuthor&Model  $actor
     * @param  string|null  $reason  Why the write was refused, or null when it succeeded.
     */
    public function record(BlogAuthor $actor, ToolCall $call, ?string $reason): void;
}
