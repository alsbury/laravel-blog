<?php

namespace Alsbury\Blog\Mcp;

use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Models\Tag;

/**
 * One write tool call: the tool, and the subject and fields the write names
 * as it learns them.
 */
final class ToolCall
{
    private Post|Tag|null $subject = null;

    private ?string $subjectTitle = null;

    /** @var list<string> */
    private array $fields = [];

    public function __construct(public readonly string $tool) {}

    /**
     * The Post or Tag the write is about.
     */
    public function about(Post|Tag $subject): self
    {
        $this->subject = $subject;

        return $this;
    }

    /**
     * The title of a subject that doesn't exist yet, such as a new Post.
     */
    public function titled(?string $title): self
    {
        $this->subjectTitle = $title;

        return $this;
    }

    /**
     * The fields the write changes, or tried to.
     *
     * @param  list<string>  $fields
     */
    public function touching(array $fields): self
    {
        $this->fields = $fields;

        return $this;
    }

    public function subject(): Post|Tag|null
    {
        return $this->subject;
    }

    /**
     * The subject's saved title, so a refused write that left the model
     * changed in memory still names it as it was.
     */
    public function subjectTitle(): ?string
    {
        return match (true) {
            $this->subject instanceof Post && $this->subject->exists => $this->subject->getOriginal('title'),
            $this->subject instanceof Tag && $this->subject->exists => $this->subject->getOriginal('name'),
            default => $this->subjectTitle,
        };
    }

    /**
     * @return list<string>
     */
    public function fields(): array
    {
        return $this->fields;
    }
}
