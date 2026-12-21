<?php

namespace Alsbury\Blog\Support;

use Closure;
use Illuminate\Support\Str;

/**
 * The URL-safe name that addresses a Post or Tag.
 */
final class Slug
{
    public const string PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    public const string FORMAT_MESSAGE = 'Use lowercase letters, numbers, and single hyphens.';

    /**
     * A Slug generated from the source text, suffixed -2, -3, … until it is
     * not taken.
     *
     * @param  Closure(string): bool  $isTaken
     */
    public static function unique(string $source, string $fallback, Closure $isTaken): string
    {
        $base = Str::slug($source) ?: $fallback;
        $slug = $base;
        $suffix = 2;

        while ($isTaken($slug)) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
