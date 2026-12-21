import type { MilkdownPlugin } from '@milkdown/kit/ctx';
import type { Node as ProseNode } from '@milkdown/kit/prose/model';
import type { EditorView, NodeView } from '@milkdown/kit/prose/view';
import { $command, $nodeSchema, $remark, $view } from '@milkdown/kit/utils';
import { createRoot } from 'react-dom/client';
import type { Root } from 'react-dom/client';
import { VideoBlockView } from '@alsbury/blog/components/blog-editor/milkdown/video-block-view';
import { VIDEO_BLOCK_LANGUAGE } from '@alsbury/blog/lib/video-embed';

/**
 * The Milkdown plugin for Video Blocks: a fenced code block labelled `embed:video`
 * holding YAML settings. In the editor it is one atomic block that shows the
 * player as the public Post will, and opens a form to change its settings.
 * It is written back as the same fenced block, so the Markdown stays the
 * source of truth for the server.
 */

type MarkdownNode = {
    type: string;
    lang?: string | null;
    value?: string;
    children?: MarkdownNode[];
};

const VIDEO_BLOCK_MDAST_TYPE = 'videoBlock';

function markVideoBlocks(node: MarkdownNode): void {
    for (const child of node.children ?? []) {
        if (child.type === 'code' && child.lang === VIDEO_BLOCK_LANGUAGE) {
            child.type = VIDEO_BLOCK_MDAST_TYPE;
        }

        markVideoBlocks(child);
    }
}

/**
 * Tells a Video Block's fenced code apart from other code while parsing,
 * before Milkdown's code block would claim it.
 */
export const remarkVideoBlock = $remark(
    'remarkVideoBlock',
    () => () => (tree: unknown) => markVideoBlocks(tree as MarkdownNode),
);

export const videoBlockSchema = $nodeSchema('video_block', () => ({
    group: 'block',
    atom: true,
    selectable: true,
    draggable: true,
    isolating: true,
    marks: '',
    attrs: {
        settings: { validate: 'string' },
    },
    parseDOM: [
        {
            tag: 'figure[data-video-block]',
            getAttrs: (dom) => ({
                settings: (dom as HTMLElement).dataset.settings ?? '',
            }),
        },
    ],
    toDOM: (node) => [
        'figure',
        { 'data-video-block': '', 'data-settings': node.attrs.settings },
    ],
    parseMarkdown: {
        match: ({ type }) => type === VIDEO_BLOCK_MDAST_TYPE,
        runner: (state, node, type) => {
            state.addNode(type, {
                settings: typeof node.value === 'string' ? node.value : '',
            });
        },
    },
    toMarkdown: {
        match: (node) => node.type.name === 'video_block',
        runner: (state, node) => {
            state.addNode('code', undefined, node.attrs.settings as string, {
                lang: VIDEO_BLOCK_LANGUAGE,
            });
        },
    },
}));

/**
 * Inserts a Video Block with the given YAML settings after the top-level
 * block holding the cursor, so a video never lands inside a list or quote.
 * An empty paragraph is replaced instead.
 */
export const insertVideoBlockCommand = $command(
    'InsertVideoBlock',
    (ctx) => (settings?: string) => (state, dispatch) => {
        if (!settings) {
            return false;
        }

        const video = videoBlockSchema.type(ctx).create({ settings });
        const { $from } = state.selection;
        const tr = state.tr;

        if ($from.depth === 0) {
            tr.replaceSelectionWith(video);
        } else if (
            $from.node(1).type.name === 'paragraph' &&
            $from.node(1).content.size === 0
        ) {
            tr.replaceWith($from.before(1), $from.after(1), video);
        } else {
            tr.insert($from.after(1), video);
        }

        dispatch?.(tr.scrollIntoView());

        return true;
    },
);

class VideoBlockNodeView implements NodeView {
    dom: HTMLElement;

    private root: Root;

    private selected = false;

    constructor(
        private node: ProseNode,
        private view: EditorView,
        private getPos: () => number | undefined,
    ) {
        this.dom = document.createElement('div');
        this.dom.contentEditable = 'false';
        this.dom.dataset.videoBlock = '';
        this.root = createRoot(this.dom);
        this.render();
    }

    update(node: ProseNode): boolean {
        if (node.type !== this.node.type) {
            return false;
        }

        this.node = node;
        this.render();

        return true;
    }

    selectNode(): void {
        this.selected = true;
        this.render();
    }

    deselectNode(): void {
        this.selected = false;
        this.render();
    }

    stopEvent(event: Event): boolean {
        const target = event.target;

        return (
            target instanceof Element &&
            target.closest('button, input, textarea, a, iframe') !== null
        );
    }

    ignoreMutation(): boolean {
        return true;
    }

    destroy(): void {
        const root = this.root;

        window.setTimeout(() => root.unmount());
    }

    private render(): void {
        this.root.render(
            <VideoBlockView
                settings={this.node.attrs.settings as string}
                selected={this.selected}
                editable={this.view.editable}
                onChange={(settings) => this.setSettings(settings)}
                onRemove={() => this.remove()}
            />,
        );
    }

    private setSettings(settings: string): void {
        const position = this.getPos();

        if (position === undefined) {
            return;
        }

        this.view.dispatch(
            this.view.state.tr.setNodeAttribute(position, 'settings', settings),
        );
    }

    private remove(): void {
        const position = this.getPos();

        if (position === undefined) {
            return;
        }

        this.view.dispatch(
            this.view.state.tr.delete(position, position + this.node.nodeSize),
        );
        this.view.focus();
    }
}

export const videoBlockView = $view(
    videoBlockSchema.node,
    () => (node, view, getPos) => new VideoBlockNodeView(node, view, getPos),
);

export const videoBlock: MilkdownPlugin[] = [
    remarkVideoBlock,
    videoBlockSchema,
    videoBlockView,
    insertVideoBlockCommand,
].flat();
