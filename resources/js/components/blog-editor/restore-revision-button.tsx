import { router } from '@inertiajs/react';
import { History } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { ConfirmDialog } from '@alsbury/blog/components/blog-editor/confirm-dialog';
import { useBlogRoute } from '@alsbury/blog/lib/routes';

/**
 * Restores a Revision as a new save, confirming first when the Post is
 * Scheduled or Published.
 */
export function RestoreRevisionButton({
    postId,
    revisionId,
    isScheduledOrPublished,
}: {
    postId: number;
    revisionId: number;
    isScheduledOrPublished: boolean;
}) {
    const route = useBlogRoute();

    function restoreRevision() {
        router.post(
            route('posts.revisions.restore', {
                post: postId,
                revision: revisionId,
            }),
            {},
            { preserveScroll: true },
        );
    }

    const button = (
        <Button
            type="button"
            size="sm"
            variant="outline"
            onClick={isScheduledOrPublished ? undefined : restoreRevision}
        >
            <History /> Restore
        </Button>
    );

    if (!isScheduledOrPublished) {
        return button;
    }

    return (
        <ConfirmDialog
            trigger={button}
            title="Restore this Revision onto a Scheduled or Published Post?"
            description="The Post is Scheduled or Published, so readers will see the restored content. It keeps its URL and publish date, and the restore can itself be undone from Revisions."
            confirmLabel="Restore"
            onConfirm={restoreRevision}
        />
    );
}
