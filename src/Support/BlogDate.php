<?php

namespace Alsbury\Blog\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Blog dates in the configured site timezone. Moments are stored in UTC.
 */
final class BlogDate
{
    /**
     * The ISO 8601 forms tools accept, with or without milliseconds, seconds and offset.
     *
     * @var list<string>
     */
    public const array ISO_FORMATS = ['Y-m-d\\TH:i:s.vP', 'Y-m-d\\TH:i:s.v\\Z', 'Y-m-d\\TH:i:sP', 'Y-m-d\\TH:iP', 'Y-m-d\\TH:i:s\\Z', 'Y-m-d\\TH:i\\Z', 'Y-m-d\\TH:i:s', 'Y-m-d\\TH:i'];

    public static function timezone(): string
    {
        return (string) config('blog.timezone');
    }

    /**
     * A copy of the moment in the Blog timezone.
     */
    public static function local(?CarbonInterface $moment): ?CarbonInterface
    {
        return $moment?->copy()->setTimezone(self::timezone());
    }

    public static function display(?CarbonInterface $moment): ?string
    {
        return self::local($moment)?->format('F j, Y');
    }

    /**
     * An ISO 8601 moment in UTC, read in the Blog timezone when it has no
     * offset.
     */
    public static function fromIso(string $value): CarbonImmutable
    {
        return CarbonImmutable::parse($value, self::timezone())->utc();
    }
}
