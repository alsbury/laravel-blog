import { Head, Link, router, useForm } from '@inertiajs/react';
import { Pencil, RotateCcw, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import { ConfirmDialog } from '@alsbury/blog/components/blog-editor/confirm-dialog';
import InputError from '@alsbury/blog/components/input-error';
import { useDashboardBreadcrumbs } from '@alsbury/blog/lib/breadcrumbs';
import { useBlogRoute } from '@alsbury/blog/lib/routes';
import type { DashboardTagRow } from '@alsbury/blog/types';

const tabs: { label: string; deleted: boolean }[] = [
    { label: 'Tags', deleted: false },
    { label: 'Deleted', deleted: true },
];

export default function TagsIndex({
    tags,
    deleted,
}: {
    tags: DashboardTagRow[];
    deleted: boolean;
}) {
    const [editing, setEditing] = useState<DashboardTagRow | null>(null);
    const route = useBlogRoute();

    useDashboardBreadcrumbs('Tags', 'tags.index');

    return (
        <>
            <Head title="Tags" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <div>
                    <h1 className="text-xl font-semibold">Tags</h1>
                    <p className="text-sm text-muted-foreground">
                        Tags are created from the Post editor. Rename or remove
                        them here.
                    </p>
                </div>

                <div className="flex flex-wrap items-center gap-3 border-b">
                    {tabs.map((tab) => (
                        <Link
                            key={tab.label}
                            href={route('tags.index', undefined, {
                                deleted: tab.deleted ? 1 : undefined,
                            })}
                            preserveScroll
                            className={cn(
                                '-mb-px border-b-2 px-3 py-2 text-sm font-medium',
                                deleted === tab.deleted
                                    ? 'border-foreground'
                                    : 'border-transparent text-muted-foreground',
                            )}
                        >
                            {tab.label}
                        </Link>
                    ))}
                </div>

                {tags.length === 0 ? (
                    <p className="py-12 text-center text-sm text-muted-foreground">
                        {deleted ? 'No deleted Tags.' : 'No Tags yet.'}
                    </p>
                ) : (
                    <div className="overflow-x-auto rounded-md border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left text-xs text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-2 font-medium">
                                        Name
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Slug
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Posts
                                    </th>
                                    <th className="px-4 py-2">
                                        <span className="sr-only">Actions</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {tags.map((tag) => (
                                    <tr key={tag.id} className="border-t">
                                        <td className="px-4 py-2 font-medium">
                                            {tag.name}
                                        </td>
                                        <td className="px-4 py-2 text-muted-foreground">
                                            /blog/tag/{tag.slug}
                                        </td>
                                        <td className="px-4 py-2 text-muted-foreground">
                                            {tag.postsCount}
                                        </td>
                                        <td className="px-4 py-2 text-right whitespace-nowrap">
                                            {tag.isDeleted ? (
                                                <DeletedTagActions tag={tag} />
                                            ) : (
                                                <TagActions
                                                    tag={tag}
                                                    onEdit={() =>
                                                        setEditing(tag)
                                                    }
                                                />
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>

            {editing && (
                <EditTagDialog tag={editing} onClose={() => setEditing(null)} />
            )}
        </>
    );
}

function TagActions({
    tag,
    onEdit,
}: {
    tag: DashboardTagRow;
    onEdit: () => void;
}) {
    const route = useBlogRoute();

    return (
        <>
            <Button variant="ghost" size="sm" onClick={onEdit}>
                <Pencil /> Edit
            </Button>
            <ConfirmDialog
                trigger={
                    <Button variant="ghost" size="sm">
                        <Trash2 /> Delete
                    </Button>
                }
                title={`Delete the Tag “${tag.name}”?`}
                description={`It is hidden from readers but stays on its ${tag.postsCount} ${tag.postsCount === 1 ? 'Post' : 'Posts'} until you restore it or delete it permanently.`}
                confirmLabel="Delete Tag"
                onConfirm={() => router.delete(route('tags.destroy', tag.id))}
            />
        </>
    );
}

function DeletedTagActions({ tag }: { tag: DashboardTagRow }) {
    const route = useBlogRoute();

    return (
        <>
            <Button
                variant="outline"
                size="sm"
                onClick={() => router.patch(route('tags.restore', tag.id))}
            >
                <RotateCcw /> Restore
            </Button>{' '}
            <ConfirmDialog
                trigger={
                    <Button variant="ghost" size="sm">
                        Delete permanently
                    </Button>
                }
                title={`Delete the Tag “${tag.name}” permanently?`}
                description={`It is removed from ${tag.postsCount} ${tag.postsCount === 1 ? 'Post' : 'Posts'}. No Post is deleted. This cannot be undone.`}
                confirmLabel="Delete permanently"
                onConfirm={() =>
                    router.delete(route('tags.force-destroy', tag.id))
                }
            />
        </>
    );
}

function EditTagDialog({
    tag,
    onClose,
}: {
    tag: DashboardTagRow;
    onClose: () => void;
}) {
    const form = useForm({ name: tag.name, slug: tag.slug });
    const route = useBlogRoute();

    function submit(event: FormEvent) {
        event.preventDefault();
        form.put(route('tags.update', tag.id), { onSuccess: onClose });
    }

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent>
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>Edit Tag</DialogTitle>
                    </DialogHeader>
                    <div className="grid gap-2">
                        <Label htmlFor="tag-name">Name</Label>
                        <Input
                            id="tag-name"
                            value={form.data.name}
                            maxLength={50}
                            onChange={(event) =>
                                form.setData('name', event.target.value)
                            }
                        />
                        <InputError message={form.errors.name} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="tag-slug">Slug</Label>
                        <Input
                            id="tag-slug"
                            value={form.data.slug}
                            onChange={(event) =>
                                form.setData('slug', event.target.value)
                            }
                        />
                        <InputError message={form.errors.slug} />
                    </div>
                    <DialogFooter>
                        <Button type="submit" disabled={form.processing}>
                            Save
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
