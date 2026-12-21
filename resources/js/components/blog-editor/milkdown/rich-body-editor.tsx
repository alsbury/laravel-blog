import {
    defaultValueCtx,
    Editor,
    editorViewOptionsCtx,
    preserveSourceCtx,
    rootCtx,
} from '@milkdown/kit/core';
import type { CmdKey } from '@milkdown/kit/core';
import { clipboard } from '@milkdown/kit/plugin/clipboard';
import { history } from '@milkdown/kit/plugin/history';
import {
    listener,
    listenerConfigCtx,
    listenerCtx,
} from '@milkdown/kit/plugin/listener';
import {
    commonmark,
    createCodeBlockCommand,
    toggleEmphasisCommand,
    toggleInlineCodeCommand,
    toggleStrongCommand,
    wrapInBlockquoteCommand,
    wrapInBulletListCommand,
    wrapInHeadingCommand,
    wrapInOrderedListCommand,
} from '@milkdown/kit/preset/commonmark';
import { gfm } from '@milkdown/kit/preset/gfm';
import { callCommand, insert, replaceAll } from '@milkdown/kit/utils';
import { Milkdown, MilkdownProvider, useEditor } from '@milkdown/react';
import {
    Bold,
    Code,
    Heading2,
    Heading3,
    Italic,
    List,
    ListOrdered,
    Quote,
    SquareCode,
} from 'lucide-react';
import { useEffect, useImperativeHandle, useRef } from 'react';
import type { ReactNode, Ref } from 'react';
import { Button } from '@/components/ui/button';
import {
    galleryBlock,
    insertGalleryBlockCommand,
} from '@alsbury/blog/components/blog-editor/milkdown/gallery-block-plugin';
import {
    htmlEmbed,
    insertHtmlEmbedCommand,
} from '@alsbury/blog/components/blog-editor/milkdown/html-embed-plugin';
import {
    imageBlock,
    insertImageBlockCommand,
} from '@alsbury/blog/components/blog-editor/milkdown/image-block-plugin';
import {
    insertVideoBlockCommand,
    videoBlock,
} from '@alsbury/blog/components/blog-editor/milkdown/video-block-plugin';

export type RichBodyEditorHandle = {
    insertMarkdown: (markdown: string) => void;
    insertImageBlock: (settings: string) => void;
    insertVideoBlock: (settings: string) => void;
    insertGalleryBlock: (settings: string) => void;
    insertHtmlEmbed: (html: string) => void;
};

type Props = {
    value: string;
    onChange: (value: string) => void;
    onImageFile: (file: File) => void;
    handle: Ref<RichBodyEditorHandle>;
    actions: ReactNode;
};

function firstImage(files: FileList | undefined | null): File | null {
    return (
        Array.from(files ?? []).find((file) =>
            file.type.startsWith('image/'),
        ) ?? null
    );
}

/**
 * Milkdown with the CommonMark and GFM features the Blog renders, plus
 * Image, Video, Gallery and HTML Embed Blocks. Markdown stays the stored format: blocks the writer does not
 * touch keep their original Markdown.
 */
function RichBodyEditorInner({
    value,
    onChange,
    onImageFile,
    handle,
    actions,
}: Props) {
    const lastMarkdown = useRef(value);
    const callbacks = useRef({ onChange, onImageFile });

    useEffect(() => {
        callbacks.current = { onChange, onImageFile };
    });

    const { get, loading } = useEditor((root) =>
        Editor.make()
            .config((ctx) => {
                ctx.set(rootCtx, root);
                ctx.set(defaultValueCtx, lastMarkdown.current);
                ctx.set(preserveSourceCtx, true);
                // Report every change at once: a debounced report would be
                // lost when the writer switches to Markdown or saves first.
                ctx.set(listenerConfigCtx, { debounce: 0 });
                ctx.update(editorViewOptionsCtx, (options) => ({
                    ...options,
                    attributes: {
                        'aria-label': 'Body',
                        class: 'prose prose-lg max-w-none prose-blog min-h-[24rem] outline-none',
                    },
                    handlePaste: (_view, event) => {
                        const file = firstImage(event.clipboardData?.files);

                        if (!file) {
                            return false;
                        }

                        callbacks.current.onImageFile(file);

                        return true;
                    },
                    handleDrop: (_view, event) => {
                        const file = firstImage(event.dataTransfer?.files);

                        if (!file) {
                            return false;
                        }

                        event.preventDefault();
                        callbacks.current.onImageFile(file);

                        return true;
                    },
                }));
                ctx.get(listenerCtx).markdownUpdated(
                    (_ctx, markdown, previous) => {
                        if (markdown === previous) {
                            return;
                        }

                        lastMarkdown.current = markdown;
                        callbacks.current.onChange(markdown);
                    },
                );
            })
            .use(commonmark)
            .use(gfm)
            .use(history)
            .use(clipboard)
            .use(listener)
            .use(videoBlock)
            .use(galleryBlock)
            .use(imageBlock)
            .use(htmlEmbed),
    );

    useEffect(() => {
        if (loading || value === lastMarkdown.current) {
            return;
        }

        lastMarkdown.current = value;
        get()?.action(replaceAll(value, true));
    }, [value, loading, get]);

    useImperativeHandle(handle, () => ({
        insertMarkdown: (markdown) => get()?.action(insert(markdown)),
        insertImageBlock: (settings) =>
            get()?.action(callCommand(insertImageBlockCommand.key, settings)),
        insertVideoBlock: (settings) =>
            get()?.action(callCommand(insertVideoBlockCommand.key, settings)),
        insertGalleryBlock: (settings) =>
            get()?.action(callCommand(insertGalleryBlockCommand.key, settings)),
        insertHtmlEmbed: (html) =>
            get()?.action(callCommand(insertHtmlEmbedCommand.key, html)),
    }));

    function run<T>(command: CmdKey<T>, payload?: T) {
        get()?.action(callCommand(command, payload));
    }

    const tools = [
        { label: 'Bold', icon: Bold, run: () => run(toggleStrongCommand.key) },
        {
            label: 'Italic',
            icon: Italic,
            run: () => run(toggleEmphasisCommand.key),
        },
        {
            label: 'Inline code',
            icon: Code,
            run: () => run(toggleInlineCodeCommand.key),
        },
        {
            label: 'Heading 2',
            icon: Heading2,
            run: () => run(wrapInHeadingCommand.key, 2),
        },
        {
            label: 'Heading 3',
            icon: Heading3,
            run: () => run(wrapInHeadingCommand.key, 3),
        },
        {
            label: 'Bulleted list',
            icon: List,
            run: () => run(wrapInBulletListCommand.key),
        },
        {
            label: 'Numbered list',
            icon: ListOrdered,
            run: () => run(wrapInOrderedListCommand.key),
        },
        {
            label: 'Quote',
            icon: Quote,
            run: () => run(wrapInBlockquoteCommand.key),
        },
        {
            label: 'Code block',
            icon: SquareCode,
            run: () => run(createCodeBlockCommand.key),
        },
    ];

    return (
        <div className="flex min-h-0 flex-1 flex-col gap-2">
            <div className="flex flex-wrap items-center gap-1">
                {tools.map((tool) => (
                    <Button
                        key={tool.label}
                        type="button"
                        variant="ghost"
                        size="icon"
                        className="size-8"
                        aria-label={tool.label}
                        title={tool.label}
                        onMouseDown={(event) => event.preventDefault()}
                        onClick={tool.run}
                    >
                        <tool.icon />
                    </Button>
                ))}
                <span className="mx-1 h-5 w-px bg-border" />
                {actions}
            </div>
            <div className="min-h-[24rem] flex-1 overflow-auto rounded-md border bg-background p-6 focus-within:ring-2 focus-within:ring-ring/50">
                <Milkdown />
            </div>
        </div>
    );
}

export function RichBodyEditor(props: Props) {
    return (
        <MilkdownProvider>
            <RichBodyEditorInner {...props} />
        </MilkdownProvider>
    );
}
