import { Check } from 'lucide-react';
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
import { Spinner } from '@/components/ui/spinner';
import {
    ACCEPTED_IMAGE_TYPES,
    usePostImageUpload,
} from '@alsbury/blog/components/blog-editor/use-post-image-upload';
import type {
    UploadedImage,
    UploadStage,
} from '@alsbury/blog/components/blog-editor/use-post-image-upload';
import InputError from '@alsbury/blog/components/input-error';

const STAGES: { stage: UploadStage; label: string }[] = [
    { stage: 'preparing', label: 'Preparing upload' },
    { stage: 'uploading', label: 'Uploading to storage' },
    { stage: 'resizing', label: 'Checking and resizing' },
];

/**
 * Mount only while open, so each opening starts fresh.
 */
export function ImageUploadDialog({
    file: initialFile,
    title,
    purpose,
    hint,
    onClose,
    onUploaded,
}: {
    file: File | null;
    title: string;
    purpose: 'inline' | 'featured' | 'social';
    hint: string;
    onClose: () => void;
    onUploaded: (image: UploadedImage, alt: string) => void;
}) {
    const [file, setFile] = useState<File | null>(initialFile);
    const [alt, setAlt] = useState('');
    const { upload, stage, error } = usePostImageUpload();
    const previewUrl = useMemo(
        () => (file ? URL.createObjectURL(file) : null),
        [file],
    );
    const busy = stage !== null;
    const currentIndex = STAGES.findIndex((item) => item.stage === stage);

    async function submit() {
        if (!file) {
            return;
        }

        const image = await upload(file, purpose);

        if (image) {
            onUploaded(image, alt.trim());
            onClose();
        }
    }

    return (
        <Dialog open onOpenChange={(open) => !open && !busy && onClose()}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>{hint}</DialogDescription>
                </DialogHeader>

                {previewUrl ? (
                    <img
                        src={previewUrl}
                        alt=""
                        className="max-h-56 w-full rounded-md bg-muted object-contain"
                    />
                ) : (
                    <label className="flex h-40 cursor-pointer items-center justify-center rounded-md border-2 border-dashed text-sm text-muted-foreground hover:bg-accent">
                        Click to pick an image
                        <input
                            type="file"
                            accept={ACCEPTED_IMAGE_TYPES.join(',')}
                            className="sr-only"
                            onChange={(event) =>
                                setFile(event.target.files?.[0] ?? null)
                            }
                        />
                    </label>
                )}

                <div className="grid gap-2">
                    <Label htmlFor="image-alt">Alt text (required)</Label>
                    <Input
                        id="image-alt"
                        value={alt}
                        disabled={busy}
                        placeholder="Describe what the image shows"
                        onChange={(event) => setAlt(event.target.value)}
                    />
                </div>

                {busy && (
                    <ol className="grid gap-1 text-sm">
                        {STAGES.map((item, index) => (
                            <li
                                key={item.stage}
                                className="flex items-center gap-2"
                            >
                                {index < currentIndex ? (
                                    <Check className="size-4" />
                                ) : index === currentIndex ? (
                                    <Spinner />
                                ) : (
                                    <span className="size-4" />
                                )}
                                {item.label}
                            </li>
                        ))}
                    </ol>
                )}

                <InputError message={error ?? undefined} />

                <DialogFooter>
                    <Button variant="outline" disabled={busy} onClick={onClose}>
                        Cancel
                    </Button>
                    <Button
                        disabled={!file || alt.trim() === '' || busy}
                        onClick={submit}
                    >
                        {busy ? 'Uploading…' : 'Upload'}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
