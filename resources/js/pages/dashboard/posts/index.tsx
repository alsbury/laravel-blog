import { Head, Link, router, usePage } from '@inertiajs/react';
import { ChevronDown, Download, FileUp, Plus } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { ChangeEvent } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { ConfirmDialog } from '@alsbury/blog/components/blog-editor/confirm-dialog';
import { StatusBadge } from '@alsbury/blog/components/blog-editor/status-badge';
import InputError from '@alsbury/blog/components/input-error';
import PaginationLinks from '@alsbury/blog/components/pagination-links';
import { useDashboardBreadcrumbs } from '@alsbury/blog/lib/breadcrumbs';
import { useBlogRoute } from '@alsbury/blog/lib/routes';
import type {
    DashboardPostRow,
    ImportMatch,
    OnExistingPost,
    Paginated,
    PostStatusValue,
} from '@alsbury/blog/types';

type StatusFilter = PostStatusValue | 'deleted' | null;

type Filters = { status: StatusFilter; search: string };

type Props = {
    posts: Paginated<DashboardPostRow>;
    filters: Filters;
    importMatch?: ImportMatch | null;
};

const tabs: { label: string; status: StatusFilter }[] = [
    { label: 'All', status: null },
    { label: 'Draft', status: 'draft' },
    { label: 'Scheduled', status: 'scheduled' },
    { label: 'Published', status: 'published' },
    { label: 'Deleted', status: 'deleted' },
];

function visit(postsIndexUrl: string, filters: Filters) {
    const query = new URLSearchParams();

    if (filters.status) {
        query.set('status', filters.status);
    }

    if (filters.search) {
        query.set('search', filters.search);
    }

    router.get(
        query.size === 0 ? postsIndexUrl : `${postsIndexUrl}?${query}`,
        {},
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

export default function PostsIndex({ posts, filters, importMatch }: Props) {
    const [search, setSearch] = useState(filters.search);
    const route = useBlogRoute();
    const postsIndexUrl = route('posts.index');

    useDashboardBreadcrumbs('Posts', 'posts.index');

    useEffect(() => {
        if (search === filters.search) {
            return;
        }

        const timer = window.setTimeout(
            () => visit(postsIndexUrl, { status: filters.status, search }),
            300,
        );

        return () => window.clearTimeout(timer);
    }, [search, filters.status, filters.search, postsIndexUrl]);

    return (
        <>
            <Head title="Posts" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-center gap-3">
                    <h1 className="text-xl font-semibold">Posts</h1>
                    <NewPostButton importMatch={importMatch ?? null} />
                </div>

                <div className="flex flex-wrap items-center gap-3 border-b">
                    {tabs.map((tab) => (
                        <button
                            key={tab.label}
                            type="button"
                            onClick={() =>
                                visit(postsIndexUrl, {
                                    status: tab.status,
                                    search,
                                })
                            }
                            className={cn(
                                '-mb-px border-b-2 px-3 py-2 text-sm font-medium',
                                filters.status === tab.status
                                    ? 'border-foreground'
                                    : 'border-transparent text-muted-foreground',
                            )}
                        >
                            {tab.label}
                        </button>
                    ))}
                    <Input
                        type="search"
                        aria-label="Search titles"
                        placeholder="Search titles"
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        className="mb-2 ml-auto w-60"
                    />
                </div>

                {posts.data.length === 0 ? (
                    <p className="py-12 text-center text-sm text-muted-foreground">
                        No Posts match.
                    </p>
                ) : (
                    <div className="overflow-x-auto rounded-md border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left text-xs text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-2 font-medium">
                                        Title
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Status
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Tags
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Published
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Last updated
                                    </th>
                                    {filters.status === 'deleted' && (
                                        <th className="px-4 py-2">
                                            <span className="sr-only">
                                                Actions
                                            </span>
                                        </th>
                                    )}
                                </tr>
                            </thead>
                            <tbody>
                                {posts.data.map((post) => (
                                    <tr
                                        key={post.id}
                                        className="border-t hover:bg-muted/30"
                                    >
                                        <td className="px-4 py-2">
                                            {post.isDeleted ? (
                                                <span className="font-medium">
                                                    {post.title}
                                                </span>
                                            ) : (
                                                <Link
                                                    href={route(
                                                        'posts.edit',
                                                        post.id,
                                                    )}
                                                    className="font-medium hover:underline"
                                                >
                                                    {post.title}
                                                </Link>
                                            )}
                                            <div className="text-xs text-muted-foreground">
                                                /blog/{post.slug}
                                            </div>
                                        </td>
                                        <td className="px-4 py-2">
                                            <StatusBadge status={post.status} />
                                        </td>
                                        <td className="px-4 py-2 text-muted-foreground">
                                            {post.tags.join(', ') || '—'}
                                        </td>
                                        <td className="px-4 py-2 text-muted-foreground">
                                            {post.publishedOn ?? '—'}
                                        </td>
                                        <td className="px-4 py-2 text-muted-foreground">
                                            {post.lastUpdatedOn ?? '—'}
                                        </td>
                                        {post.isDeleted && (
                                            <td className="px-4 py-2 text-right whitespace-nowrap">
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={() =>
                                                        router.patch(
                                                            route(
                                                                'posts.restore',
                                                                post.id,
                                                            ),
                                                        )
                                                    }
                                                >
                                                    Restore
                                                </Button>{' '}
                                                <ConfirmDialog
                                                    trigger={
                                                        <Button
                                                            variant="ghost"
                                                            size="sm"
                                                        >
                                                            Delete permanently
                                                        </Button>
                                                    }
                                                    title="Delete this Post permanently?"
                                                    description={`“${post.title}” and its old links will be gone for good. This cannot be undone.`}
                                                    confirmLabel="Delete permanently"
                                                    onConfirm={() =>
                                                        router.delete(
                                                            route(
                                                                'posts.force-destroy',
                                                                post.id,
                                                            ),
                                                        )
                                                    }
                                                />
                                            </td>
                                        )}
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                <PaginationLinks links={posts.links} />
            </div>
        </>
    );
}

function NewPostButton({ importMatch }: { importMatch: ImportMatch | null }) {
    const route = useBlogRoute();
    const fileInput = useRef<HTMLInputElement>(null);
    const [importing, setImporting] = useState(false);
    const [importedFile, setImportedFile] = useState<File | null>(null);
    const [dismissedMatch, setDismissedMatch] = useState<ImportMatch | null>(
        null,
    );
    const { errors } = usePage().props;
    const isAskingAboutMatch =
        importMatch !== null &&
        importedFile !== null &&
        importMatch !== dismissedMatch;

    function upload(file: File, onExisting?: OnExistingPost) {
        router.post(
            route('posts.import'),
            { file, on_existing: onExisting },
            {
                forceFormData: true,
                onStart: () => setImporting(true),
                onFinish: () => setImporting(false),
            },
        );
    }

    function importFile(event: ChangeEvent<HTMLInputElement>) {
        const file = event.target.files?.[0];
        event.target.value = '';

        if (!file) {
            return;
        }

        setImportedFile(file);
        upload(file);
    }

    function answerMatch(onExisting: OnExistingPost) {
        setDismissedMatch(importMatch);

        if (importedFile) {
            upload(importedFile, onExisting);
        }
    }

    return (
        <div className="ml-auto flex flex-col items-end gap-1">
            <div className="flex">
                <Button asChild size="sm" className="rounded-r-none">
                    <Link href={route('posts.create')}>
                        <Plus /> New Post
                    </Link>
                </Button>
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <Button
                            size="sm"
                            className="rounded-l-none border-l border-primary-foreground/20 px-2"
                            aria-label="More ways to create a Post"
                            disabled={importing}
                        >
                            <ChevronDown />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end">
                        <DropdownMenuItem
                            onSelect={() => fileInput.current?.click()}
                        >
                            <FileUp /> Import Markdown…
                        </DropdownMenuItem>
                        <DropdownMenuItem asChild>
                            <a href={route('posts.template')} download>
                                <Download /> Download template
                            </a>
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
            <input
                ref={fileInput}
                type="file"
                accept=".md,.markdown,text/markdown"
                className="hidden"
                onChange={importFile}
            />
            <InputError message={errors.file ?? errors.on_existing} />
            <Dialog
                open={isAskingAboutMatch}
                onOpenChange={(open) => {
                    if (!open) {
                        setDismissedMatch(importMatch);
                    }
                }}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>A Post already has this Slug</DialogTitle>
                        <DialogDescription>
                            {importMatch?.isDeleted
                                ? `“${importMatch.title}” (deleted) uses the Slug in this document. Restore it from the Deleted tab to update it, or create a new Draft with a -2 Slug.`
                                : `“${importMatch?.title}” (${importMatch?.status}) uses the Slug in this document. Update that Post from the document, or create a new Draft with a -2 Slug?`}{' '}
                            Nothing is saved until you click Save.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button
                            variant={
                                importMatch?.isDeleted ? 'default' : 'outline'
                            }
                            disabled={importing}
                            onClick={() => answerMatch('new')}
                        >
                            Create a new Draft
                        </Button>
                        {!importMatch?.isDeleted && (
                            <Button
                                disabled={importing}
                                onClick={() => answerMatch('update')}
                            >
                                Update “{importMatch?.title}”
                            </Button>
                        )}
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    );
}
