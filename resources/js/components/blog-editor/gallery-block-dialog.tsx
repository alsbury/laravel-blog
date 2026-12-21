import {
    ArrowDown,
    ArrowUp,
    GripVertical,
    ImagePlus,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import type { DragEvent } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';
import { GalleryPreview } from '@alsbury/blog/components/blog-editor/gallery-preview';
import {
    ACCEPTED_IMAGE_TYPES,
    usePostImageUpload,
} from '@alsbury/blog/components/blog-editor/use-post-image-upload';
import InputError from '@alsbury/blog/components/input-error';
import {
    COLUMN_LAYOUTS,
    EMPTY_GALLERY_SETTINGS,
    GALLERY_LAYOUTS,
    MAX_COLUMNS,
    MAX_GALLERY_IMAGES,
    MIN_COLUMNS,
    galleryProblem,
    gallerySettingsToYaml,
} from '@alsbury/blog/lib/gallery-block';
import type {
    GalleryImage,
    GallerySettings,
} from '@alsbury/blog/lib/gallery-block';

const COLUMN_CHOICES = Array.from(
    { length: MAX_COLUMNS - MIN_COLUMNS + 1 },
    (_, index) => MIN_COLUMNS + index,
);

function moved<T>(items: T[], from: number, to: number): T[] {
    const next = [...items];
    const [item] = next.splice(from, 1);
    next.splice(to, 0, item);

    return next;
}

/**
 * The form for a Gallery Block: upload photos, put them in order, give each
 * alt text and an optional caption, and pick a layout. Mount only while
 * open, so each opening starts from the given settings. Saving hands back
 * the block's YAML.
 */
export function GalleryBlockDialog({
    settings: initialSettings,
    problem,
    title,
    onClose,
    onSave,
}: {
    settings?: GallerySettings;
    problem?: string;
    title: string;
    onClose: () => void;
    onSave: (yaml: string) => void;
}) {
    const [settings, setSettings] = useState<GallerySettings>(
        initialSettings ?? { ...EMPTY_GALLERY_SETTINGS, images: [] },
    );
    const [touched, setTouched] = useState(false);
    const [dragging, setDragging] = useState<number | null>(null);
    const [queue, setQueue] = useState<{ done: number; total: number } | null>(
        null,
    );
    const { upload, stage, error } = usePostImageUpload();
    const busy = queue !== null;
    const missingAlt = settings.images.findIndex(
        (image) => image.alt.trim() === '',
    );
    const currentProblem =
        galleryProblem(settings) ??
        (missingAlt === -1
            ? null
            : `photo ${missingAlt + 1} needs alt text, read out by screen readers.`);
    const shownProblem = touched ? currentProblem : (problem ?? null);

    function updateImage(index: number, changes: Partial<GalleryImage>) {
        setSettings((current) => ({
            ...current,
            images: current.images.map((image, position) =>
                position === index ? { ...image, ...changes } : image,
            ),
        }));
    }

    function moveImage(from: number, to: number) {
        if (to < 0 || to >= settings.images.length || from === to) {
            return;
        }

        setSettings((current) => ({
            ...current,
            images: moved(current.images, from, to),
        }));
    }

    function removeImage(index: number) {
        setSettings((current) => ({
            ...current,
            images: current.images.filter((_, position) => position !== index),
        }));
    }

    async function addFiles(files: File[]) {
        const room = MAX_GALLERY_IMAGES - settings.images.length;
        const images = files
            .filter((file) => file.type.startsWith('image/'))
            .slice(0, Math.max(0, room));

        if (images.length === 0) {
            return;
        }

        setQueue({ done: 0, total: images.length });

        for (const [index, file] of images.entries()) {
            const uploaded = await upload(file, 'inline');

            if (uploaded) {
                setSettings((current) => ({
                    ...current,
                    images: [
                        ...current.images,
                        { url: uploaded.url, alt: '', caption: '' },
                    ],
                }));
            }

            setQueue({ done: index + 1, total: images.length });
        }

        setQueue(null);
    }

    function dropOnRow(event: DragEvent, index: number) {
        if (dragging === null) {
            return;
        }

        event.preventDefault();
        moveImage(dragging, index);
        setDragging(null);
    }

    function save() {
        setTouched(true);

        if (currentProblem === null && !busy) {
            onSave(gallerySettingsToYaml(settings));
            onClose();
        }
    }

    return (
        <Dialog open onOpenChange={(open) => !open && !busy && onClose()}>
            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-3xl">
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>
                        Upload photos, drag them into order, and pick how they
                        are laid out on the Post.
                    </DialogDescription>
                </DialogHeader>

                <form
                    className="grid gap-5"
                    onSubmit={(event) => {
                        event.preventDefault();
                        save();
                    }}
                >
                    <fieldset className="grid gap-2">
                        <legend className="mb-2 text-sm font-medium">
                            Layout
                        </legend>
                        <div className="grid gap-2 sm:grid-cols-4">
                            {GALLERY_LAYOUTS.map((layout) => (
                                <button
                                    key={layout.value}
                                    type="button"
                                    aria-pressed={
                                        settings.layout === layout.value
                                    }
                                    onClick={() =>
                                        setSettings({
                                            ...settings,
                                            layout: layout.value,
                                        })
                                    }
                                    className={cn(
                                        'grid gap-1 rounded-md border p-3 text-left text-sm hover:bg-accent',
                                        settings.layout === layout.value &&
                                            'border-primary ring-2 ring-ring/50',
                                    )}
                                >
                                    <span className="font-medium">
                                        {layout.label}
                                    </span>
                                    <span className="text-xs text-muted-foreground">
                                        {layout.description}
                                    </span>
                                </button>
                            ))}
                        </div>
                    </fieldset>

                    {COLUMN_LAYOUTS.includes(settings.layout) && (
                        <div className="flex flex-wrap items-center gap-2 text-sm">
                            <span className="font-medium">Columns</span>
                            {[null, ...COLUMN_CHOICES].map((columns) => (
                                <Button
                                    key={columns ?? 'auto'}
                                    type="button"
                                    size="sm"
                                    variant={
                                        settings.columns === columns
                                            ? 'default'
                                            : 'outline'
                                    }
                                    aria-pressed={settings.columns === columns}
                                    onClick={() =>
                                        setSettings({ ...settings, columns })
                                    }
                                >
                                    {columns ?? 'Auto'}
                                </Button>
                            ))}
                        </div>
                    )}

                    <div className="grid gap-2">
                        <span className="text-sm font-medium">
                            Photos ({settings.images.length} of{' '}
                            {MAX_GALLERY_IMAGES})
                        </span>
                        <ol className="grid gap-2">
                            {settings.images.map((image, index) => (
                                <li
                                    key={`${image.url}-${index}`}
                                    draggable={!busy}
                                    onDragStart={(event) => {
                                        setDragging(index);
                                        event.dataTransfer.effectAllowed =
                                            'move';
                                    }}
                                    onDragEnd={() => setDragging(null)}
                                    onDragOver={(event) => {
                                        if (dragging !== null) {
                                            event.preventDefault();
                                        }
                                    }}
                                    onDrop={(event) => dropOnRow(event, index)}
                                    className={cn(
                                        'flex items-start gap-3 rounded-md border bg-card p-2',
                                        dragging === index && 'opacity-50',
                                    )}
                                    data-gallery-photo={index + 1}
                                >
                                    <GripVertical
                                        className="mt-7 size-4 shrink-0 cursor-grab text-muted-foreground"
                                        aria-hidden
                                    />
                                    <img
                                        src={image.url}
                                        alt=""
                                        className="size-20 shrink-0 rounded object-cover"
                                    />
                                    <div className="grid flex-1 gap-2">
                                        <Input
                                            aria-label={`Alt text for photo ${index + 1}`}
                                            value={image.alt}
                                            placeholder="Alt text (required): what the photo shows"
                                            onChange={(event) =>
                                                updateImage(index, {
                                                    alt: event.target.value,
                                                })
                                            }
                                        />
                                        <Input
                                            aria-label={`Caption for photo ${index + 1}`}
                                            value={image.caption}
                                            placeholder="Caption (optional)"
                                            onChange={(event) =>
                                                updateImage(index, {
                                                    caption: event.target.value,
                                                })
                                            }
                                        />
                                    </div>
                                    <div className="flex flex-col">
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            className="size-7"
                                            aria-label={`Move photo ${index + 1} up`}
                                            disabled={index === 0}
                                            onClick={() =>
                                                moveImage(index, index - 1)
                                            }
                                        >
                                            <ArrowUp />
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            className="size-7"
                                            aria-label={`Move photo ${index + 1} down`}
                                            disabled={
                                                index ===
                                                settings.images.length - 1
                                            }
                                            onClick={() =>
                                                moveImage(index, index + 1)
                                            }
                                        >
                                            <ArrowDown />
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            className="size-7"
                                            aria-label={`Remove photo ${index + 1}`}
                                            onClick={() => removeImage(index)}
                                        >
                                            <Trash2 />
                                        </Button>
                                    </div>
                                </li>
                            ))}
                        </ol>

                        {settings.images.length < MAX_GALLERY_IMAGES && (
                            <label
                                className={cn(
                                    'flex h-24 cursor-pointer items-center justify-center gap-2 rounded-md border-2 border-dashed text-sm text-muted-foreground hover:bg-accent',
                                    busy && 'pointer-events-none opacity-60',
                                )}
                                onDragOver={(event) => {
                                    if (
                                        event.dataTransfer.types.includes(
                                            'Files',
                                        )
                                    ) {
                                        event.preventDefault();
                                    }
                                }}
                                onDrop={(event) => {
                                    if (event.dataTransfer.files.length > 0) {
                                        event.preventDefault();
                                        void addFiles(
                                            Array.from(
                                                event.dataTransfer.files,
                                            ),
                                        );
                                    }
                                }}
                            >
                                {queue ? (
                                    <>
                                        <Spinner />
                                        Uploading photo{' '}
                                        {Math.min(
                                            queue.done + 1,
                                            queue.total,
                                        )}{' '}
                                        of {queue.total}
                                        {stage === 'resizing' && ' (resizing)'}…
                                    </>
                                ) : (
                                    <>
                                        <ImagePlus className="size-4" />
                                        Add photos: click to pick, or drop them
                                        here
                                    </>
                                )}
                                <input
                                    type="file"
                                    multiple
                                    accept={ACCEPTED_IMAGE_TYPES.join(',')}
                                    aria-label="Add photos"
                                    className="sr-only"
                                    disabled={busy}
                                    onChange={(event) => {
                                        const files = Array.from(
                                            event.target.files ?? [],
                                        );
                                        event.target.value = '';
                                        void addFiles(files);
                                    }}
                                />
                            </label>
                        )}
                        <InputError message={error ?? undefined} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="gallery-caption">Gallery caption</Label>
                        <Input
                            id="gallery-caption"
                            value={settings.caption}
                            placeholder="Optional text shown under the gallery"
                            onChange={(event) =>
                                setSettings({
                                    ...settings,
                                    caption: event.target.value,
                                })
                            }
                        />
                    </div>

                    {settings.images.length > 0 && (
                        <div className="grid gap-2">
                            <span className="text-sm font-medium">Preview</span>
                            <div className="rounded-md border p-3">
                                <GalleryPreview settings={settings} />
                            </div>
                        </div>
                    )}

                    <InputError
                        message={
                            shownProblem
                                ? `Gallery block: ${shownProblem}`
                                : undefined
                        }
                    />

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            disabled={busy}
                            onClick={onClose}
                        >
                            Cancel
                        </Button>
                        <Button type="submit" disabled={busy}>
                            Save gallery
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
