<?php

namespace Alsbury\Blog\Enums;

use Carbon\CarbonInterface;

/**
 * A Post's status, derived from its published date and never stored.
 */
enum PostStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Published = 'published';

    public static function fromPublishedAt(?CarbonInterface $publishedAt): self
    {
        if ($publishedAt === null) {
            return self::Draft;
        }

        return $publishedAt->isFuture() ? self::Scheduled : self::Published;
    }

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /**
     * The glossary noun for a Post with this status.
     */
    public function noun(): string
    {
        return $this === self::Draft ? 'Draft' : "{$this->label()} Post";
    }
}
