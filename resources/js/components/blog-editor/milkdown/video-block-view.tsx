import { Pencil, Trash2, Video } from 'lucide-react';
import { useMemo, useState } from 'react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { VideoBlockDialog } from '@alsbury/blog/components/blog-editor/video-block-dialog';
import { readVideoBlock } from '@alsbury/blog/lib/video-embed';

/**
 * A Video Block inside the editor: the player as the public Post shows it,
 * or what is wrong with its settings, with buttons to edit or remove it.
 */
export function VideoBlockView({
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
    const reading = useMemo(() => readVideoBlock(settings), [settings]);
    const [editing, setEditing] = useState(false);

    return (
        <figure
            className={cn(
                'not-prose my-6 overflow-hidden rounded-lg border bg-card',
                selected && 'ring-2 ring-ring',
            )}
        >
            <div className="flex items-center gap-2 border-b px-3 py-1.5 text-xs text-muted-foreground">
                <Video className="size-4" />
                <span className="flex-1 truncate">
                    {reading.ok
                        ? `${reading.embed.provider === 'youtube' ? 'YouTube' : 'Vimeo'} · ${reading.embed.title}`
                        : 'Video'}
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
                            aria-label="Remove video"
                            onClick={onRemove}
                        >
                            <Trash2 />
                        </Button>
                    </>
                )}
            </div>

            {reading.ok ? (
                <div className="relative aspect-video bg-secondary">
                    <iframe
                        src={reading.embed.embedUrl}
                        title={reading.embed.title}
                        loading="lazy"
                        allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                        referrerPolicy="strict-origin-when-cross-origin"
                        allowFullScreen
                        className="absolute inset-0 size-full border-0"
                    />
                </div>
            ) : (
                <div className="grid gap-2 p-4 text-sm">
                    <p className="text-destructive">
                        This video will show as code until it is fixed:{' '}
                        {reading.problem}
                    </p>
                    <pre className="overflow-x-auto rounded bg-muted p-2 font-mono text-xs">
                        {settings}
                    </pre>
                </div>
            )}

            {reading.ok && reading.embed.caption && (
                <figcaption className="px-3 py-2 text-center text-sm text-muted-foreground">
                    {reading.embed.caption}
                </figcaption>
            )}

            {editing && (
                <VideoBlockDialog
                    title="Edit video"
                    settings={reading.settings}
                    problem={reading.ok ? undefined : reading.problem}
                    onClose={() => setEditing(false)}
                    onSave={onChange}
                />
            )}
        </figure>
    );
}
