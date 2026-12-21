import { Images, Pencil, Trash2 } from 'lucide-react';
import { useMemo, useState } from 'react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { GalleryBlockDialog } from '@alsbury/blog/components/blog-editor/gallery-block-dialog';
import { GalleryPreview } from '@alsbury/blog/components/blog-editor/gallery-preview';
import {
    GALLERY_LAYOUTS,
    readGalleryBlock,
} from '@alsbury/blog/lib/gallery-block';

/**
 * A Gallery Block inside the editor: its photos laid out as the public Post
 * shows them, or what is wrong with its settings, with buttons to edit or
 * remove it.
 */
export function GalleryBlockView({
    settings,
    selected,
    editable,
    onChange,
    onRemove,
}: {
    settings: string;
    selected: boolean;
    editable: boolean;
    onChange: (settings: string) => void;
    onRemove: () => void;
}) {
    const reading = useMemo(() => readGalleryBlock(settings), [settings]);
    const [editing, setEditing] = useState(false);
    const layout = GALLERY_LAYOUTS.find(
        (option) => option.value === reading.settings.layout,
    );
    const count = reading.settings.images.length;

    return (
        <div
            className={cn(
                'not-prose my-6 overflow-hidden rounded-lg border bg-card',
                selected && 'ring-2 ring-ring',
            )}
        >
            <div className="flex items-center gap-2 border-b px-3 py-1.5 text-xs text-muted-foreground">
                <Images className="size-4" />
                <span className="flex-1 truncate">
                    {reading.ok
                        ? `Gallery · ${layout?.label ?? reading.settings.layout} · ${count} ${count === 1 ? 'photo' : 'photos'}`
                        : 'Gallery'}
                </span>
                {editable && (
                    <>
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            onClick={() => setEditing(true)}
                        >
                            <Pencil /> Edit
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            aria-label="Remove gallery"
                            onClick={onRemove}
                        >
                            <Trash2 />
                        </Button>
                    </>
                )}
            </div>

            {reading.ok ? (
                <div className="p-3">
                    <GalleryPreview settings={reading.settings} />
                </div>
            ) : (
                <div className="grid gap-2 p-4 text-sm">
                    <p className="text-destructive">
                        This gallery will show as code until it is fixed:{' '}
                        {reading.problem}
                    </p>
                    <pre className="overflow-x-auto rounded bg-muted p-2 font-mono text-xs">
                        {settings}
                    </pre>
                </div>
            )}

            {editing && (
                <GalleryBlockDialog
                    title="Edit gallery"
                    settings={reading.settings}
                    problem={reading.ok ? undefined : reading.problem}
                    onClose={() => setEditing(false)}
                    onSave={onChange}
                />
            )}
        </div>
    );
}
