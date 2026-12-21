import { Link } from '@inertiajs/react';
import { cn } from '@/lib/utils';
import type { Paginated } from '@alsbury/blog/types';

/**
 * Previous and Next links for a paginated list, shown only when there is
 * another page to go to.
 */
export default function PaginationLinks({
    links,
    previousLabel = '← Previous',
    nextLabel = 'Next →',
    preserveScroll = false,
    className,
    linkClassName,
}: {
    links: Paginated<unknown>['links'];
    previousLabel?: string;
    nextLabel?: string;
    preserveScroll?: boolean;
    className?: string;
    linkClassName?: string;
}) {
    if (!links.prev && !links.next) {
        return null;
    }

    return (
        <nav
            aria-label="Pagination"
            className={cn('flex justify-between text-sm', className)}
        >
            {links.prev ? (
                <Link
                    href={links.prev}
                    preserveScroll={preserveScroll}
                    className={linkClassName}
                >
                    {previousLabel}
                </Link>
            ) : (
                <span />
            )}
            {links.next && (
                <Link
                    href={links.next}
                    preserveScroll={preserveScroll}
                    className={linkClassName}
                >
                    {nextLabel}
                </Link>
            )}
        </nav>
    );
}
