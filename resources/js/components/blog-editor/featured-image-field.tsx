import { ImageIcon } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { ImageUploadDialog } from '@alsbury/blog/components/blog-editor/image-upload-dialog';
import InputError from '@alsbury/blog/components/input-error';

export type FeaturedImageValue = {
    id: number;
    url: string;
    alt: string;
};

export function FeaturedImageField({
    value,
    error,
    onChange,
    purpose = 'featured',
    addLabel = 'Add featured image',
    addHint = 'At least 1200 px wide. Used for social cards.',
    dialogTitle = 'Featured image',
    dialogHint = 'JPEG, PNG, or WebP, at least 1200 px wide. Replacing or removing it deletes the old file when you save.',
    onGenerate,
}: {
    value: FeaturedImageValue | null;
    error?: string;
    onChange: (image: FeaturedImageValue | null) => void;
    purpose?: 'featured' | 'social';
    addLabel?: string;
    addHint?: string;
    dialogTitle?: string;
    dialogHint?: string;
    onGenerate?: () => void;
}) {
    const [open, setOpen] = useState(false);

    return (
        <div className="grid gap-2">
            {value ? (
                <>
                    <img
                        src={value.url}
                        alt={value.alt}
                        className="aspect-[1.91/1] w-full rounded-md object-cover"
                    />
                    <Input
                        value={value.alt}
                        placeholder="Alt text (required)"
                        aria-label="Featured image alt text"
                        maxLength={420}
                        onChange={(event) =>
                            onChange({ ...value, alt: event.target.value })
                        }
                    />
                    <div className="flex flex-wrap gap-2">
                        {onGenerate && (
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={onGenerate}
                            >
                                Generate
                            </Button>
                        )}
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() => setOpen(true)}
                        >
                            Replace
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            onClick={() => onChange(null)}
                        >
                            Remove
                        </Button>
                    </div>
                </>
            ) : (
                <div className="grid gap-2">
                    <button
                        type="button"
                        onClick={() => setOpen(true)}
                        className="flex aspect-[1.91/1] w-full flex-col items-center justify-center gap-1 rounded-md border-2 border-dashed text-sm text-muted-foreground hover:bg-accent"
                    >
                        <ImageIcon className="size-5" />
                        {addLabel}
                        <span className="text-xs">{addHint}</span>
                    </button>
                    {onGenerate && (
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={onGenerate}
                        >
                            Generate social card
                        </Button>
                    )}
                </div>
            )}
            <InputError message={error} />
            {open && (
                <ImageUploadDialog
                    file={null}
                    title={dialogTitle}
                    purpose={purpose}
                    hint={dialogHint}
                    onClose={() => setOpen(false)}
                    onUploaded={(image, alt) =>
                        onChange({ id: image.id, url: image.url, alt })
                    }
                />
            )}
        </div>
    );
}
