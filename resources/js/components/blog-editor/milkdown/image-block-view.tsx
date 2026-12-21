import { Image as ImageIcon, Pencil, Trash2 } from 'lucide-react';
import { useMemo, useState } from 'react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { ImageBlockDialog } from '@alsbury/blog/components/blog-editor/image-block-dialog';
import { readImageBlock } from '@alsbury/blog/lib/image-block';

/**
 * An Image Block inside the editor: the photo as the public Post shows it,
 * or what is wrong with its settings, with buttons to edit or remove it.
 */
export function ImageBlockView({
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
    const reading = useMemo(() => readImageBlock(settings), [settings]);
    const [editing, setEditing] = useState(false);

    return (
        <figure
            className={cn(
                'not-prose my-6 overflow-hidden rounded-lg border bg-card',
                selected && 'ring-2 ring-ring',
            )}
        >
            <div className="flex items-center gap-2 border-b px-3 py-1.5 text-xs text-muted-foreground">
                <ImageIcon className="size-4" />
                <span className="flex-1 truncate">
                    {reading.ok
                        ? reading.settings.alt || 'Image'
                        : 'Image'}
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
                            aria-label="Remove image"
                            onClick={onRemove}
                        >
                            <Trash2 />
                        </Button>
                    </>
                )}
            </div>

            {reading.ok ? (
                <img
                    src={reading.settings.url}
                    alt={reading.settings.alt}
                    className="max-h-[32rem] w-full bg-secondary object-contain"
                />
            ) : (
                <div className="grid gap-2 p-4 text-sm">
                    <p className="text-destructive">
                        This image will show as code until it is fixed:{' '}
                        {reading.problem}
                    </p>
                    <pre className="overflow-x-auto rounded bg-muted p-2 font-mono text-xs">
                        {settings}
                    </pre>
                </div>
            )}

            {reading.ok && reading.settings.caption && (
                <figcaption className="px-3 py-2 text-center text-sm text-muted-foreground">
                    {reading.settings.caption}
                </figcaption>
            )}

            {editing && (
                <ImageBlockDialog
                    title="Edit image"
                    settings={reading.settings}
                    problem={reading.ok ? undefined : reading.problem}
                    onClose={() => setEditing(false)}
                    onSave={onChange}
                />
            )}
        </figure>
    );
}
