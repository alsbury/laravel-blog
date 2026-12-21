import { usePage } from '@inertiajs/react';

/**
 * Tells Staff that the Blog they are looking at is switched off for
 * everyone else, so they can check it before launch.
 */
export function BlogHiddenBanner() {
    const { blogPublic, blogVisible } = usePage().props;

    if (blogPublic || !blogVisible) {
        return null;
    }

    return (
        <div className="border-b border-brand bg-brand-soft px-4 py-2 text-center text-sm text-ink">
            The Blog is hidden from the public. Only Staff can see it.
        </div>
    );
}
