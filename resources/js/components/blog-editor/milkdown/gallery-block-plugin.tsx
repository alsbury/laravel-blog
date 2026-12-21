import type { MilkdownPlugin } from '@milkdown/kit/ctx';
import type { Node as ProseNode } from '@milkdown/kit/prose/model';
import type { EditorView, NodeView } from '@milkdown/kit/prose/view';
import { $command, $nodeSchema, $remark, $view } from '@milkdown/kit/utils';
import { createRoot } from 'react-dom/client';
import type { Root } from 'react-dom/client';
import { GalleryBlockView } from '@alsbury/blog/components/blog-editor/milkdown/gallery-block-view';
import { GALLERY_BLOCK_LANGUAGE } from '@alsbury/blog/lib/gallery-block';

/**
 * The Milkdown plugin for Gallery Blocks: a fenced code block labelled `embed:gallery`
 * holding YAML settings. In the editor it is one atomic block that shows the
 * photos in their layout as the public Post will, and opens a form to change
 * them.
 * It is written back as the same fenced block, so the Markdown stays the
 * source of truth for the server.
 */

type MarkdownNode = {
    type: string;
    lang?: string | null;
    value?: string;
    children?: MarkdownNode[];
};

const GALLERY_BLOCK_MDAST_TYPE = 'galleryBlock';

function markGalleryBlocks(node: MarkdownNode): void {
    for (const child of node.children ?? []) {
        if (child.type === 'code' && child.lang === GALLERY_BLOCK_LANGUAGE) {
            child.type = GALLERY_BLOCK_MDAST_TYPE;
        }

        markGalleryBlocks(child);
    }
}

/**
 * Tells a Gallery Block's fenced code apart from other code while parsing,
 * before Milkdown's code block would claim it.
 */
export const remarkGalleryBlock = $remark(
    'remarkGalleryBlock',
    () => () => (tree: unknown) => markGalleryBlocks(tree as MarkdownNode),
);

export const galleryBlockSchema = $nodeSchema('gallery_block', () => ({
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
            tag: 'figure[data-gallery-block]',
            getAttrs: (dom) => ({
                settings: (dom as HTMLElement).dataset.settings ?? '',
            }),
        },
    ],
    toDOM: (node) => [
        'figure',
        { 'data-gallery-block': '', 'data-settings': node.attrs.settings },
    ],
    parseMarkdown: {
        match: ({ type }) => type === GALLERY_BLOCK_MDAST_TYPE,
        runner: (state, node, type) => {
            state.addNode(type, {
                settings: typeof node.value === 'string' ? node.value : '',
            });
        },
    },
    toMarkdown: {
        match: (node) => node.type.name === 'gallery_block',
        runner: (state, node) => {
            state.addNode('code', undefined, node.attrs.settings as string, {
                lang: GALLERY_BLOCK_LANGUAGE,
            });
        },
    },
}));

/**
 * Inserts a Gallery Block with the given YAML settings after the top-level
 * block holding the cursor, so a gallery never lands inside a list or quote.
 * An empty paragraph is replaced instead.
 */
export const insertGalleryBlockCommand = $command(
    'InsertGalleryBlock',
    (ctx) => (settings?: string) => (state, dispatch) => {
        if (!settings) {
            return false;
        }

        const gallery = galleryBlockSchema.type(ctx).create({ settings });
        const { $from } = state.selection;
        const tr = state.tr;

        if ($from.depth === 0) {
            tr.replaceSelectionWith(gallery);
        } else if (
            $from.node(1).type.name === 'paragraph' &&
            $from.node(1).content.size === 0
        ) {
            tr.replaceWith($from.before(1), $from.after(1), gallery);
        } else {
            tr.insert($from.after(1), gallery);
        }

        dispatch?.(tr.scrollIntoView());

        return true;
    },
);

class GalleryBlockNodeView implements NodeView {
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
        this.dom.dataset.galleryBlock = '';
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
            <GalleryBlockView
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

export const galleryBlockView = $view(
    galleryBlockSchema.node,
    () => (node, view, getPos) => new GalleryBlockNodeView(node, view, getPos),
);

export const galleryBlock: MilkdownPlugin[] = [
    remarkGalleryBlock,
    galleryBlockSchema,
    galleryBlockView,
    insertGalleryBlockCommand,
].flat();
