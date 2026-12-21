import { CodeXml, FileCode, ImagePlus, Images, Type, Video } from 'lucide-react';
import { useRef, useState } from 'react';
import type { ClipboardEvent, DragEvent } from 'react';
import { Button } from '@/components/ui/button';
import { GalleryBlockDialog } from '@alsbury/blog/components/blog-editor/gallery-block-dialog';
import { HtmlEmbedDialog } from '@alsbury/blog/components/blog-editor/html-embed-dialog';
import { ImageUploadDialog } from '@alsbury/blog/components/blog-editor/image-upload-dialog';
import { RichBodyEditor } from '@alsbury/blog/components/blog-editor/milkdown/rich-body-editor';
import type { RichBodyEditorHandle } from '@alsbury/blog/components/blog-editor/milkdown/rich-body-editor';
import { VideoBlockDialog } from '@alsbury/blog/components/blog-editor/video-block-dialog';
import { imageSettingsToYaml } from '@alsbury/blog/lib/image-block';

type Mode = 'rich' | 'markdown';

function firstImage(files: FileList): File | null {
    return (
        Array.from(files).find((file) => file.type.startsWith('image/')) ?? null
    );
}

/**
 * Join a block of Markdown onto the body at a position, a blank line on
 * either side.
 */
function insertBlockAt(value: string, position: number, block: string) {
    const before = value.slice(0, position).replace(/\s*$/, '');
    const after = value.slice(position).replace(/^\s*/, '');

    return [before, block, after].filter((part) => part !== '').join('\n\n');
}

/**
 * The body editor. The rich editor (Milkdown) shows the Post much as it will
 * read, with Image, Video, Gallery and HTML Embed Blocks; the Markdown view edits the stored
 * source directly. Pasting, dropping, or picking an image opens the upload
 * dialog, which inserts an embed:image block at the cursor.
 */
export function MarkdownBodyEditor({
    value,
    onChange,
}: {
    value: string;
    onChange: (value: string) => void;
}) {
    const textarea = useRef<HTMLTextAreaElement>(null);
    const rich = useRef<RichBodyEditorHandle>(null);
    const [mode, setMode] = useState<Mode>('rich');
    const [imageDialog, setImageDialog] = useState<{
        file: File | null;
    } | null>(null);
    const [videoDialogOpen, setVideoDialogOpen] = useState(false);
    const [galleryDialogOpen, setGalleryDialogOpen] = useState(false);
    const [htmlEmbedDialogOpen, setHtmlEmbedDialogOpen] = useState(false);

    function insertBlock(markdown: string) {
        if (mode === 'rich' && rich.current) {
            rich.current.insertMarkdown(markdown);

            return;
        }

        onChange(
            insertBlockAt(
                value,
                textarea.current?.selectionStart ?? value.length,
                markdown,
            ),
        );
    }

    function insertVideo(settings: string) {
        if (mode === 'rich' && rich.current) {
            rich.current.insertVideoBlock(settings);

            return;
        }

        insertBlock(`\`\`\`embed:video\n${settings}\n\`\`\``);
    }

    function insertGallery(settings: string) {
        if (mode === 'rich' && rich.current) {
            rich.current.insertGalleryBlock(settings);

            return;
        }

        insertBlock(`\`\`\`embed:gallery\n${settings}\n\`\`\``);
    }

    function insertImage(url: string, alt: string) {
        const settings = imageSettingsToYaml({ url, alt, caption: '' });

        if (mode === 'rich' && rich.current) {
            rich.current.insertImageBlock(settings);

            return;
        }

        insertBlock(`\`\`\`embed:image\n${settings}\n\`\`\``);
    }

    function insertHtmlEmbed(html: string) {
        if (mode === 'rich' && rich.current) {
            rich.current.insertHtmlEmbed(html);

            return;
        }

        insertBlock(`\`\`\`embed:html\n${html}\n\`\`\``);
    }

    function handlePaste(event: ClipboardEvent<HTMLTextAreaElement>) {
        const file = firstImage(event.clipboardData.files);

        if (file) {
            event.preventDefault();
            setImageDialog({ file });
        }
    }

    function handleDrop(event: DragEvent<HTMLTextAreaElement>) {
        const file = firstImage(event.dataTransfer.files);

        if (file) {
            event.preventDefault();
            setImageDialog({ file });
        }
    }

    const actions = (
        <>
            <Button
                type="button"
                variant="outline"
                size="icon"
                aria-label="Image"
                title="Image"
                onClick={() => setImageDialog({ file: null })}
            >
                <ImagePlus />
            </Button>
            <Button
                type="button"
                variant="outline"
                size="icon"
                aria-label="Video"
                title="Video"
                onClick={() => setVideoDialogOpen(true)}
            >
                <Video />
            </Button>
            <Button
                type="button"
                variant="outline"
                size="icon"
                aria-label="Gallery"
                title="Gallery"
                onClick={() => setGalleryDialogOpen(true)}
            >
                <Images />
            </Button>
            <Button
                type="button"
                variant="outline"
                size="icon"
                aria-label="HTML embed"
                title="HTML embed"
                onClick={() => setHtmlEmbedDialogOpen(true)}
            >
                <CodeXml />
            </Button>
            <Button
                type="button"
                variant="ghost"
                size="sm"
                className="ml-auto"
                onClick={() => setMode(mode === 'rich' ? 'markdown' : 'rich')}
            >
                {mode === 'rich' ? (
                    <>
                        <FileCode /> Edit Markdown
                    </>
                ) : (
                    <>
                        <Type /> Rich editor
                    </>
                )}
            </Button>
        </>
    );

    return (
        <div className="flex min-h-0 flex-1 flex-col gap-2">
            {mode === 'rich' ? (
                <RichBodyEditor
                    handle={rich}
                    value={value}
                    onChange={onChange}
                    onImageFile={(file) => setImageDialog({ file })}
                    actions={actions}
                />
            ) : (
                <>
                    <div className="flex items-center gap-2">{actions}</div>
                    <span className="text-xs text-muted-foreground">
                        Markdown. Paste or drop an image to upload it.
                    </span>
                    <textarea
                        ref={textarea}
                        aria-label="Body"
                        value={value}
                        onChange={(event) => onChange(event.target.value)}
                        onPaste={handlePaste}
                        onDrop={handleDrop}
                        className="min-h-[24rem] flex-1 resize-none rounded-md border bg-background p-4 font-mono text-sm leading-6 outline-none focus-visible:ring-2 focus-visible:ring-ring/50"
                    />
                </>
            )}
            {imageDialog && (
                <ImageUploadDialog
                    file={imageDialog.file}
                    title="Insert image"
                    purpose="inline"
                    hint="JPEG, PNG, or WebP, up to 20 MB and 25 megapixels."
                    onClose={() => setImageDialog(null)}
                    onUploaded={(image, alt) =>
                        insertImage(image.url, alt.replace(/[[\]]/g, ''))
                    }
                />
            )}
            {videoDialogOpen && (
                <VideoBlockDialog
                    title="Insert video"
                    onClose={() => setVideoDialogOpen(false)}
                    onSave={insertVideo}
                />
            )}
            {galleryDialogOpen && (
                <GalleryBlockDialog
                    title="Insert gallery"
                    onClose={() => setGalleryDialogOpen(false)}
                    onSave={insertGallery}
                />
            )}
            {htmlEmbedDialogOpen && (
                <HtmlEmbedDialog
                    title="Insert embed"
                    onClose={() => setHtmlEmbedDialogOpen(false)}
                    onSave={insertHtmlEmbed}
                />
            )}
        </div>
    );
}
