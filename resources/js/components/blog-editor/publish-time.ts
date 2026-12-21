import type { PostStatusValue } from '@alsbury/blog/types';

/**
 * The current moment as a datetime-local value ("YYYY-MM-DDTHH:mm") in the
 * Blog's timezone, so it compares and submits the same way the server reads it.
 */
export function nowInTimezone(timezone: string): string {
    const parts = Object.fromEntries(
        new Intl.DateTimeFormat('en-CA', {
            timeZone: timezone,
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
            hourCycle: 'h23',
        })
            .formatToParts(new Date())
            .map((part) => [part.type, part.value]),
    );

    return `${parts.year}-${parts.month}-${parts.day}T${parts.hour}:${parts.minute}`;
}

export function statusFor(
    publishedAt: string | null,
    timezone: string,
): PostStatusValue {
    if (!publishedAt) {
        return 'draft';
    }

    return publishedAt > nowInTimezone(timezone) ? 'scheduled' : 'published';
}
