/**
 * Client-side social card: Canvas → PNG Blob → blog social image upload.
 * Layout: template lane (left / center / bottom), then copy and background.
 * From prototype/social-card-generator variant C.
 */

import { useEffect, useRef, useState } from 'react';
import type { Dispatch, SetStateAction } from 'react';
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
import { Textarea } from '@/components/ui/textarea';
import { cn } from '@/lib/utils';
import { usePostImageUpload } from '@alsbury/blog/components/blog-editor/use-post-image-upload';
import type { UploadedImage } from '@alsbury/blog/components/blog-editor/use-post-image-upload';

const SOCIAL_CARD_WIDTH = 1200;
const SOCIAL_CARD_HEIGHT = 630;
const DEFAULT_BACKGROUND = '/images/social-default.png';

type Template = 'left' | 'center' | 'bottom';

type SocialCardDraft = {
    title: string;
    eyebrow: string;
    backgroundUrl: string;
    template: Template;
};

type Props = {
    open: boolean;
    initialTitle: string;
    featuredUrl: string | null;
    onClose: () => void;
    onApplied: (image: UploadedImage, alt: string) => void;
};

function loadImage(url: string): Promise<HTMLImageElement> {
    return new Promise((resolve, reject) => {
        const image = new Image();
        image.crossOrigin = 'anonymous';
        image.onload = () => resolve(image);
        image.onerror = () => reject(new Error(`Could not load ${url}`));
        image.src = url;
    });
}

function wrapLines(
    ctx: CanvasRenderingContext2D,
    text: string,
    maxWidth: number,
): string[] {
    const words = text.trim().split(/\s+/).filter(Boolean);

    if (words.length === 0) {
        return [];
    }

    const lines: string[] = [];
    let line = words[0];

    for (let i = 1; i < words.length; i++) {
        const next = `${line} ${words[i]}`;

        if (ctx.measureText(next).width <= maxWidth) {
            line = next;
        } else {
            lines.push(line);
            line = words[i];
        }
    }

    lines.push(line);

    return lines.slice(0, 5);
}

async function drawSocialCard(
    draft: SocialCardDraft,
): Promise<HTMLCanvasElement> {
    await document.fonts.ready;

    const canvas = document.createElement('canvas');
    canvas.width = SOCIAL_CARD_WIDTH;
    canvas.height = SOCIAL_CARD_HEIGHT;
    const ctx = canvas.getContext('2d');

    if (!ctx) {
        throw new Error('Canvas is unavailable in this browser.');
    }

    const background = await loadImage(draft.backgroundUrl);
    const scale = Math.max(
        SOCIAL_CARD_WIDTH / background.width,
        SOCIAL_CARD_HEIGHT / background.height,
    );
    const drawnWidth = background.width * scale;
    const drawnHeight = background.height * scale;
    ctx.drawImage(
        background,
        (SOCIAL_CARD_WIDTH - drawnWidth) / 2,
        (SOCIAL_CARD_HEIGHT - drawnHeight) / 2,
        drawnWidth,
        drawnHeight,
    );

    const wash =
        draft.template === 'center'
            ? 'rgba(0,0,0,0.55)'
            : draft.template === 'bottom'
              ? 'rgba(0,0,0,0.35)'
              : 'rgba(0,0,0,0.5)';
    ctx.fillStyle = wash;
    ctx.fillRect(0, 0, SOCIAL_CARD_WIDTH, SOCIAL_CARD_HEIGHT);

    if (draft.template === 'bottom') {
        const gradient = ctx.createLinearGradient(
            0,
            220,
            0,
            SOCIAL_CARD_HEIGHT,
        );
        gradient.addColorStop(0, 'rgba(0,0,0,0)');
        gradient.addColorStop(1, 'rgba(0,0,0,0.85)');
        ctx.fillStyle = gradient;
        ctx.fillRect(0, 220, SOCIAL_CARD_WIDTH, SOCIAL_CARD_HEIGHT - 220);
    }

    const padX = draft.template === 'center' ? 120 : 72;
    const maxTextWidth = SOCIAL_CARD_WIDTH - padX * 2;
    const textX = draft.template === 'center' ? SOCIAL_CARD_WIDTH / 2 : padX;
    const align = draft.template === 'center' ? 'center' : 'left';
    const hasEyebrow = draft.eyebrow.trim() !== '';
    const eyebrowGap = 36;
    const lineHeight = 92;

    ctx.font = '400 84px "Bebas Neue", Impact, sans-serif';
    const titleLines = wrapLines(ctx, draft.title || 'Untitled', maxTextWidth);
    const titleBlockHeight = titleLines.length * lineHeight;

    let eyebrowY: number;
    let titleStartY: number;

    if (draft.template === 'center') {
        const stackHeight =
            (hasEyebrow ? 28 + eyebrowGap : 0) + titleBlockHeight;
        const stackTop = (SOCIAL_CARD_HEIGHT - stackHeight) / 2;
        eyebrowY = stackTop + 28;
        titleStartY = stackTop + (hasEyebrow ? 28 + eyebrowGap : 0) + 70;
    } else if (draft.template === 'bottom') {
        const bottomPad = 72;
        titleStartY =
            SOCIAL_CARD_HEIGHT -
            bottomPad -
            (titleLines.length - 1) * lineHeight;
        eyebrowY = hasEyebrow ? titleStartY - 70 - eyebrowGap : titleStartY;
    } else {
        eyebrowY = 120;
        titleStartY = hasEyebrow ? 200 : 160;
    }

    if (hasEyebrow) {
        ctx.fillStyle = '#ffcf4b';
        ctx.font = '500 28px Inter, sans-serif';
        ctx.textAlign = align;
        ctx.fillText(draft.eyebrow.trim().toUpperCase(), textX, eyebrowY);
    }

    ctx.fillStyle = '#ffffff';
    ctx.font = '400 84px "Bebas Neue", Impact, sans-serif';
    ctx.textAlign = align;
    titleLines.forEach((line, index) => {
        ctx.fillText(line, textX, titleStartY + index * lineHeight);
    });

    if (draft.template !== 'center') {
        ctx.strokeStyle = '#ffcf4b';
        ctx.lineWidth = 3;
        const underlineY =
            draft.template === 'bottom'
                ? SOCIAL_CARD_HEIGHT - 48
                : titleStartY + titleLines.length * lineHeight - 24;
        ctx.beginPath();
        ctx.moveTo(padX, underlineY);
        ctx.lineTo(padX + 180, underlineY);
        ctx.stroke();
    }

    return canvas;
}

async function canvasToPngFile(canvas: HTMLCanvasElement): Promise<File> {
    const blob = await new Promise<Blob>((resolve, reject) => {
        canvas.toBlob(
            (result) =>
                result
                    ? resolve(result)
                    : reject(new Error('canvas.toBlob failed')),
            'image/png',
        );
    });

    return new File([blob], 'social-card.png', { type: 'image/png' });
}

function TemplateSchematic({ template }: { template: Template }) {
    return (
        <div className="relative h-16 overflow-hidden rounded border border-white/10 bg-zinc-900">
            <div className="absolute inset-0 opacity-40 [background:radial-gradient(circle_at_75%_35%,#52525b,transparent_50%)]" />
            {template === 'left' && (
                <div className="absolute top-3 left-2.5 flex w-[70%] flex-col gap-1.5">
                    <div className="h-1.5 w-10 rounded-sm bg-[#ffcf4b]" />
                    <div className="h-2 w-full rounded-sm bg-white" />
                    <div className="h-2 w-[85%] rounded-sm bg-white" />
                    <div className="mt-0.5 h-1 w-8 rounded-sm bg-[#ffcf4b]" />
                </div>
            )}
            {template === 'center' && (
                <div className="absolute inset-x-3 top-1/2 flex -translate-y-1/2 flex-col items-center gap-1.5">
                    <div className="h-1.5 w-12 rounded-sm bg-[#ffcf4b]" />
                    <div className="h-2 w-[85%] rounded-sm bg-white" />
                    <div className="h-2 w-[60%] rounded-sm bg-white" />
                </div>
            )}
            {template === 'bottom' && (
                <>
                    <div className="absolute inset-x-0 bottom-0 h-[55%] bg-gradient-to-t from-black to-transparent" />
                    <div className="absolute right-2.5 bottom-2.5 left-2.5 flex flex-col gap-1.5">
                        <div className="h-1.5 w-10 rounded-sm bg-[#ffcf4b]" />
                        <div className="h-2 w-full rounded-sm bg-white" />
                        <div className="h-2 w-[75%] rounded-sm bg-white" />
                        <div className="mt-0.5 h-1 w-8 rounded-sm bg-[#ffcf4b]" />
                    </div>
                </>
            )}
        </div>
    );
}

function Fields({
    draft,
    setDraft,
    featuredUrl,
}: {
    draft: SocialCardDraft;
    setDraft: Dispatch<SetStateAction<SocialCardDraft>>;
    featuredUrl: string | null;
}) {
    return (
        <div className="grid gap-3">
            <div className="grid gap-1.5">
                <Label htmlFor="social-card-title">Title</Label>
                <Textarea
                    id="social-card-title"
                    value={draft.title}
                    rows={3}
                    onChange={(event) =>
                        setDraft((current) => ({
                            ...current,
                            title: event.target.value,
                        }))
                    }
                />
            </div>
            <div className="grid gap-1.5">
                <Label htmlFor="social-card-eyebrow">Eyebrow</Label>
                <Input
                    id="social-card-eyebrow"
                    value={draft.eyebrow}
                    onChange={(event) =>
                        setDraft((current) => ({
                            ...current,
                            eyebrow: event.target.value,
                        }))
                    }
                />
            </div>
            <div className="grid gap-1.5">
                <Label>Background</Label>
                <div className="flex flex-wrap gap-2">
                    <Button
                        type="button"
                        size="sm"
                        variant={
                            draft.backgroundUrl === DEFAULT_BACKGROUND
                                ? 'default'
                                : 'outline'
                        }
                        onClick={() =>
                            setDraft((current) => ({
                                ...current,
                                backgroundUrl: DEFAULT_BACKGROUND,
                            }))
                        }
                    >
                        Default card
                    </Button>
                    {featuredUrl && (
                        <Button
                            type="button"
                            size="sm"
                            variant={
                                draft.backgroundUrl === featuredUrl
                                    ? 'default'
                                    : 'outline'
                            }
                            onClick={() =>
                                setDraft((current) => ({
                                    ...current,
                                    backgroundUrl: featuredUrl,
                                }))
                            }
                        >
                            Featured image
                        </Button>
                    )}
                </div>
            </div>
        </div>
    );
}

export function SocialCardGenerator({
    open,
    initialTitle,
    featuredUrl,
    onClose,
    onApplied,
}: Props) {
    const [draft, setDraft] = useState<SocialCardDraft>({
        title: initialTitle,
        eyebrow: 'Alsbury Blog',
        backgroundUrl: DEFAULT_BACKGROUND,
        template: 'left',
    });
    const [fontsReady, setFontsReady] = useState(false);
    const [previewUrl, setPreviewUrl] = useState<string | null>(null);
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);
    const previewRef = useRef<string | null>(null);
    const { upload, stage, error: uploadError } = usePostImageUpload();
    const templates: Template[] = ['left', 'center', 'bottom'];

    useEffect(() => {
        let cancelled = false;
        document.fonts.ready.then(() => {
            if (!cancelled) {
                setFontsReady(true);
            }
        });

        return () => {
            cancelled = true;
        };
    }, []);

    useEffect(() => {
        let cancelled = false;

        async function render() {
            try {
                const canvas = await drawSocialCard(draft);
                const blob = await new Promise<Blob | null>((resolve) =>
                    canvas.toBlob(resolve, 'image/png'),
                );

                if (cancelled || !blob) {
                    return;
                }

                if (previewRef.current) {
                    URL.revokeObjectURL(previewRef.current);
                }

                const url = URL.createObjectURL(blob);
                previewRef.current = url;
                setPreviewUrl(url);
                setError(null);
            } catch (caught) {
                if (!cancelled) {
                    setError(
                        caught instanceof Error
                            ? caught.message
                            : 'Could not draw the card.',
                    );
                }
            }
        }

        if (fontsReady) {
            void render();
        }

        return () => {
            cancelled = true;
        };
    }, [draft, fontsReady]);

    useEffect(() => {
        return () => {
            if (previewRef.current) {
                URL.revokeObjectURL(previewRef.current);
            }
        };
    }, []);

    async function apply() {
        setBusy(true);
        setError(null);

        try {
            const canvas = await drawSocialCard(draft);
            const file = await canvasToPngFile(canvas);
            const image = await upload(file, 'social');

            if (!image) {
                setError(
                    uploadError ?? 'The social card could not be uploaded.',
                );

                return;
            }

            onApplied(image, draft.title.trim() || 'Social card');
        } catch (caught) {
            setError(
                caught instanceof Error
                    ? caught.message
                    : 'Could not export the card.',
            );
        } finally {
            setBusy(false);
        }
    }

    const drawing = !previewUrl && !error;
    const applying = busy || stage !== null;

    return (
        <Dialog open={open} onOpenChange={(next) => !next && onClose()}>
            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-3xl">
                <DialogHeader>
                    <DialogTitle>Generate social card</DialogTitle>
                    <DialogDescription>
                        Pick a layout first, then edit the copy.
                    </DialogDescription>
                </DialogHeader>
                <div className="grid gap-4">
                    <div className="grid grid-cols-3 gap-2">
                        {templates.map((template) => (
                            <button
                                key={template}
                                type="button"
                                className={cn(
                                    'rounded-md border p-1.5 text-left text-xs capitalize',
                                    draft.template === template
                                        ? 'border-brand bg-brand/10'
                                        : 'hover:bg-accent',
                                )}
                                onClick={() =>
                                    setDraft((current) => ({
                                        ...current,
                                        template,
                                    }))
                                }
                            >
                                <TemplateSchematic template={template} />
                                <span className="mt-1 block px-0.5">
                                    {template}
                                </span>
                            </button>
                        ))}
                    </div>
                    <div className="grid gap-4 md:grid-cols-[1fr_1.2fr]">
                        <Fields
                            draft={draft}
                            setDraft={setDraft}
                            featuredUrl={featuredUrl}
                        />
                        <div className="grid gap-2">
                            {previewUrl ? (
                                <img
                                    src={previewUrl}
                                    alt=""
                                    className="aspect-[1200/630] w-full rounded-md border object-cover"
                                />
                            ) : (
                                <div className="flex aspect-[1200/630] items-center justify-center rounded-md border text-sm text-muted-foreground">
                                    {fontsReady ? 'Drawing…' : 'Loading fonts…'}
                                </div>
                            )}
                            {(error || uploadError) && (
                                <p className="text-sm text-destructive">
                                    {error ?? uploadError}
                                </p>
                            )}
                        </div>
                    </div>
                </div>
                <DialogFooter>
                    <Button type="button" variant="outline" onClick={onClose}>
                        Cancel
                    </Button>
                    <Button
                        type="button"
                        disabled={applying || drawing || !previewUrl}
                        onClick={() => void apply()}
                    >
                        {applying ? (
                            <>
                                <Spinner /> Uploading…
                            </>
                        ) : (
                            'Use as social image'
                        )}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
