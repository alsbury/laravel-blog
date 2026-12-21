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
    EMPTY_IMAGE_SETTINGS,
    imageProblem,
    imageSettingsToYaml,
    readImageBlock,
} from '@alsbury/blog/lib/image-block';
import type { ImageSettings } from '@alsbury/blog/lib/image-block';

/**
 * The form for an Image Block's settings. Mount only while open, so each
 * opening starts from the given settings. Saving hands back the block's YAML.
 */
export function ImageBlockDialog({
    settings: initialSettings,
    problem,
    title,
    onClose,
    onSave,
}: {
    settings?: ImageSettings;
    problem?: string;
    title: string;
    onClose: () => void;
    onSave: (yaml: string) => void;
}) {
    const [settings, setSettings] = useState<ImageSettings>(
        initialSettings ?? EMPTY_IMAGE_SETTINGS,
    );
    const [touched, setTouched] = useState(false);
    const reading = useMemo(
        () => readImageBlock(imageSettingsToYaml(settings)),
        [settings],
    );
    const currentProblem =
        imageProblem(settings) ??
        (settings.alt.trim() === ''
            ? 'it needs alt text, read out by screen readers.'
            : null);
    const shownProblem = currentProblem
        ? touched
            ? currentProblem
            : (problem ?? currentProblem)
        : undefined;

    function save() {
        setTouched(true);

        if (reading.ok && currentProblem === null) {
            onSave(imageSettingsToYaml(settings));
            onClose();
        }
    }

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>
                        An uploaded image, with alt text and an optional
                        caption.
                    </DialogDescription>
                </DialogHeader>

                <form
                    className="grid gap-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        save();
                    }}
                >
                    {settings.url !== '' && (
                        <img
                            src={settings.url}
                            alt=""
                            className="max-h-56 w-full rounded-md bg-muted object-contain"
                        />
                    )}

                    <div className="grid gap-2">
                        <Label htmlFor="image-block-alt">
                            Alt text (required, read out by screen readers)
                        </Label>
                        <Input
                            id="image-block-alt"
                            value={settings.alt}
                            placeholder="Describe what the image shows"
                            onChange={(event) =>
                                setSettings({
                                    ...settings,
                                    alt: event.target.value,
                                })
                            }
                        />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="image-block-caption">Caption</Label>
                        <Input
                            id="image-block-caption"
                            value={settings.caption}
                            placeholder="Optional text shown under the image"
                            onChange={(event) =>
                                setSettings({
                                    ...settings,
                                    caption: event.target.value,
                                })
                            }
                        />
                    </div>

                    <InputError
                        message={
                            shownProblem
                                ? `Image block: ${shownProblem}`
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
                        <Button type="submit">Save image</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
