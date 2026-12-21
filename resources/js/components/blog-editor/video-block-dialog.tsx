import { useMemo, useState } from 'react';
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
import InputError from '@alsbury/blog/components/input-error';
import {
    EMPTY_VIDEO_SETTINGS,
    readVideoSettings,
    videoSettingsToYaml,
} from '@alsbury/blog/lib/video-embed';
import type { VideoSettings } from '@alsbury/blog/lib/video-embed';

const FIELDS: {
    key: keyof VideoSettings;
    label: string;
    placeholder: string;
}[] = [
    {
        key: 'url',
        label: 'YouTube or Vimeo link (required)',
        placeholder: 'https://www.youtube.com/watch?v=…',
    },
    {
        key: 'title',
        label: 'Title (required, read out by screen readers)',
        placeholder: 'What the video shows',
    },
    {
        key: 'caption',
        label: 'Caption',
        placeholder: 'Optional text shown under the player',
    },
    {
        key: 'start',
        label: 'Start at',
        placeholder: 'Seconds (90) or minutes and seconds (1:30)',
    },
];

/**
 * The form for a Video Block's settings. Mount only while open, so each
 * opening starts from the given settings. Saving hands back the block's YAML.
 */
export function VideoBlockDialog({
    settings: initialSettings,
    problem,
    title,
    onClose,
    onSave,
}: {
    settings?: VideoSettings;
    problem?: string;
    title: string;
    onClose: () => void;
    onSave: (yaml: string) => void;
}) {
    const [settings, setSettings] = useState<VideoSettings>(
        initialSettings ?? EMPTY_VIDEO_SETTINGS,
    );
    const [touched, setTouched] = useState(false);
    const reading = useMemo(() => readVideoSettings(settings), [settings]);
    const shownProblem = reading.ok
        ? undefined
        : touched
          ? reading.problem
          : problem;

    function save() {
        setTouched(true);

        if (reading.ok) {
            onSave(videoSettingsToYaml(settings));
            onClose();
        }
    }

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>
                        A YouTube or Vimeo video, played from YouTube's
                        privacy-enhanced domain or Vimeo without tracking.
                    </DialogDescription>
                </DialogHeader>

                <form
                    className="grid gap-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        save();
                    }}
                >
                    {FIELDS.map((field) => (
                        <div key={field.key} className="grid gap-2">
                            <Label htmlFor={`video-${field.key}`}>
                                {field.label}
                            </Label>
                            <Input
                                id={`video-${field.key}`}
                                value={settings[field.key]}
                                placeholder={field.placeholder}
                                onChange={(event) =>
                                    setSettings({
                                        ...settings,
                                        [field.key]: event.target.value,
                                    })
                                }
                            />
                        </div>
                    ))}

                    {reading.ok && (
                        <div className="relative aspect-video overflow-hidden rounded-md bg-muted">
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
                    )}

                    <InputError
                        message={
                            shownProblem
                                ? `Video block: ${shownProblem}`
                                : undefined
                        }
                    />

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={onClose}
                        >
                            Cancel
                        </Button>
                        <Button type="submit">Save video</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
