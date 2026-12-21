import { router, usePage } from '@inertiajs/react';
import { ExternalLink } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';
import { RestoreRevisionButton } from '@alsbury/blog/components/blog-editor/restore-revision-button';
import InputError from '@alsbury/blog/components/input-error';
import { useBlogRoute } from '@alsbury/blog/lib/routes';
import type {
    PostRevisionDiff,
    PostRevisionSummary,
    RevisionSourceValue,
} from '@alsbury/blog/types';

const FIELD_LABELS: Record<string, string> = {
    title: 'Title',
    slug: 'Slug',
    excerpt: 'Excerpt',
    body: 'Body',
    meta_description: 'Meta description',
    canonical_url: 'Canonical URL',
    featured_image_id: 'Featured image',
    featured_image_alt: 'Featured image alt text',
    social_image_id: 'Social image',
    social_image_alt: 'Social image alt text',
    tags: 'Tags',
};

const SOURCE_LABELS: Record<RevisionSourceValue, string> = {
    edited: 'Edited',
    imported: 'Imported',
    restored: 'Restored',
};

type Props = {
    postId: number;
    postSlug: string;
    isScheduledOrPublished: boolean;
    canRestore: boolean;
    revisions: PostRevisionSummary[] | undefined;
    diff: PostRevisionDiff | null | undefined;
    timezone: string;
};

function formatTime(iso: string | null, timezone: string): string {
    if (!iso) {
        return '';
    }

    return new Intl.DateTimeFormat('en-US', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: timezone,
    }).format(new Date(iso));
}

function lineClass(line: string): string {
    if (line.startsWith('@@')) {
        return 'text-muted-foreground';
    }

    if (line.startsWith('+')) {
        return 'bg-green-500/10 text-green-700 dark:text-green-400';
    }

    if (line.startsWith('-')) {
        return 'bg-red-500/10 text-red-700 dark:text-red-400';
    }

    return '';
}

export function RevisionsPanel({
    postId,
    postSlug,
    isScheduledOrPublished,
    canRestore,
    revisions,
    diff,
    timezone,
}: Props) {
    const [loading, setLoading] = useState(false);
    const route = useBlogRoute();
    const { errors } = usePage().props;

    function showDiff(revisionId: number, compare: 'previous' | 'current') {
        router.reload({
            only: ['revisionDiff'],
            data: { revision: revisionId, compare },
            onStart: () => setLoading(true),
            onFinish: () => setLoading(false),
        });
    }

    if (revisions === undefined) {
        return (
            <div className="grid gap-2">
                <Skeleton className="h-14 w-full" />
                <Skeleton className="h-14 w-full" />
                <Skeleton className="h-14 w-full" />
            </div>
        );
    }

    if (revisions.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                No Revisions yet. Each save that changes the Post keeps one.
            </p>
        );
    }

    return (
        <div className="grid gap-4 lg:grid-cols-[16rem_minmax(0,1fr)]">
            <ol className="grid content-start gap-2">
                {revisions.map((revision) => (
                    <li key={revision.id}>
                        <button
                            type="button"
                            onClick={() => showDiff(revision.id, 'previous')}
                            className={cn(
                                'w-full rounded-md border p-2 text-left text-sm hover:bg-accent',
                                diff?.revision_id === revision.id &&
                                    'border-foreground',
                            )}
                        >
                            <div className="flex items-center justify-between gap-2">
                                <span className="font-medium">
                                    {formatTime(revision.created_at, timezone)}
                                </span>
                                <Badge
                                    variant={
                                        revision.source === 'edited'
                                            ? 'outline'
                                            : 'secondary'
                                    }
                                >
                                    {SOURCE_LABELS[revision.source]}
                                </Badge>
                            </div>
                            <div className="text-xs text-muted-foreground">
                                {revision.author}
                                {revision.agent && ` via ${revision.agent}`}
                            </div>
                            <div className="mt-1 text-xs text-muted-foreground">
                                {revision.changed
                                    .map(
                                        (field) => FIELD_LABELS[field] ?? field,
                                    )
                                    .join(', ') || 'No changes'}
                            </div>
                        </button>
                    </li>
                ))}
            </ol>

            <div className="min-w-0">
                {diff ? (
                    <div className="grid gap-3">
                        <div className="flex items-center gap-2">
                            <Button
                                type="button"
                                size="sm"
                                variant={
                                    diff.compare === 'previous'
                                        ? 'secondary'
                                        : 'ghost'
                                }
                                onClick={() =>
                                    showDiff(diff.revision_id, 'previous')
                                }
                            >
                                Against previous Revision
                            </Button>
                            <Button
                                type="button"
                                size="sm"
                                variant={
                                    diff.compare === 'current'
                                        ? 'secondary'
                                        : 'ghost'
                                }
                                onClick={() =>
                                    showDiff(diff.revision_id, 'current')
                                }
                            >
                                Against current Post
                            </Button>
                            {loading && <Spinner />}
                            <div className="ml-auto flex items-center gap-2">
                                <Button asChild size="sm" variant="ghost">
                                    <a
                                        href={route('blog.show', postSlug, {
                                            revision: diff.revision_id,
                                        })}
                                        target="_blank"
                                        rel="noreferrer"
                                    >
                                        <ExternalLink /> Preview
                                    </a>
                                </Button>
                                {canRestore && (
                                    <RestoreRevisionButton
                                        postId={postId}
                                        revisionId={diff.revision_id}
                                        isScheduledOrPublished={
                                            isScheduledOrPublished
                                        }
                                    />
                                )}
                            </div>
                        </div>
                        <InputError message={errors.revision} />
                        {diff.fields.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                {diff.compare === 'current'
                                    ? 'This Revision matches the current Post.'
                                    : 'Nothing changed.'}
                            </p>
                        ) : (
                            diff.fields.map(({ field, diff: text }) => (
                                <section key={field} className="grid gap-1">
                                    <h3 className="text-sm font-medium">
                                        {FIELD_LABELS[field] ?? field}
                                    </h3>
                                    <pre className="overflow-x-auto rounded-md border p-2 font-mono text-xs whitespace-pre-wrap">
                                        {text.split('\n').map((line, index) => (
                                            <div
                                                key={index}
                                                className={lineClass(line)}
                                            >
                                                {line || ' '}
                                            </div>
                                        ))}
                                    </pre>
                                </section>
                            ))
                        )}
                    </div>
                ) : (
                    <p className="text-sm text-muted-foreground">
                        {loading
                            ? 'Loading…'
                            : 'Choose a Revision to see what changed.'}
                    </p>
                )}
            </div>
        </div>
    );
}
