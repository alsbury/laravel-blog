import type { MilkdownPlugin } from '@milkdown/kit/ctx';
import type { Node as ProseNode } from '@milkdown/kit/prose/model';
import type { EditorView, NodeView } from '@milkdown/kit/prose/view';
import { $command, $nodeSchema, $remark, $view } from '@milkdown/kit/utils';
import { createRoot } from 'react-dom/client';
import type { Root } from 'react-dom/client';
import { ImageBlockView } from '@alsbury/blog/components/blog-editor/milkdown/image-block-view';
import {
    IMAGE_BLOCK_LANGUAGE,
    markdownImageToYaml,
} from '@alsbury/blog/lib/image-block';

/**
 * The Milkdown plugin for Image Blocks: a fenced code block labelled
 * `embed:image` holding YAML settings. In the editor it is one atomic block
 * that shows the photo as the public Post will, and opens a form to change
 * its alt text and caption. An old Markdown image is read as the same block
 * and written back as the fenced form.
 */

type MarkdownNode = {
    type: string;
    lang?: string | null;
    value?: string;
    url?: string;
    alt?: string | null;
    title?: string | null;
    children?: MarkdownNode[];
};

const IMAGE_BLOCK_MDAST_TYPE = 'imageBlock';

function markImageBlocks(node: MarkdownNode): void {
    if (node.children) {
        node.children = node.children.map((child) => {
            if (child.type === 'code' && child.lang === IMAGE_BLOCK_LANGUAGE) {
                return { ...child, type: IMAGE_BLOCK_MDAST_TYPE };
            }

            if (child.type === 'image') {
                return {
                    type: IMAGE_BLOCK_MDAST_TYPE,
                    value: markdownImageToYaml(
                        child.url ?? '',
                        child.alt ?? '',
                        child.title,
                    ),
                };
            }

            markImageBlocks(child);

            return child;
        });
    }
}

/**
 * Tells an Image Block's fenced code apart from other code while parsing,
 * before Milkdown's code block would claim it.
 */
export const remarkImageBlock = $remark(
    'remarkImageBlock',
    () => () => (tree: unknown) => markImageBlocks(tree as MarkdownNode),
);

export const imageBlockSchema = $nodeSchema('image_block', () => ({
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
            tag: 'figure[data-image-block]',
            getAttrs: (dom) => ({
                settings: (dom as HTMLElement).dataset.settings ?? '',
            }),
        },
    ],
    toDOM: (node) => [
        'figure',
        { 'data-image-block': '', 'data-settings': node.attrs.settings },
    ],
    parseMarkdown: {
        match: ({ type }) => type === IMAGE_BLOCK_MDAST_TYPE,
        runner: (state, node, type) => {
            state.addNode(type, {
                settings: typeof node.value === 'string' ? node.value : '',
            });
        },
    },
    toMarkdown: {
        match: (node) => node.type.name === 'image_block',
        runner: (state, node) => {
            state.addNode('code', undefined, node.attrs.settings as string, {
                lang: IMAGE_BLOCK_LANGUAGE,
            });
        },
    },
}));

/**
 * Inserts an Image Block with the given YAML settings after the top-level
 * block holding the cursor, so an image never lands inside a list or quote.
 * An empty paragraph is replaced instead.
 */
export const insertImageBlockCommand = $command(
    'InsertImageBlock',
    (ctx) => (settings?: string) => (state, dispatch) => {
        if (!settings) {
            return false;
        }

        const image = imageBlockSchema.type(ctx).create({ settings });
        const { $from } = state.selection;
        const tr = state.tr;

        if ($from.depth === 0) {
            tr.replaceSelectionWith(image);
        } else if (
            $from.node(1).type.name === 'paragraph' &&
            $from.node(1).content.size === 0
        ) {
            tr.replaceWith($from.before(1), $from.after(1), image);
        } else {
            tr.insert($from.after(1), image);
        }

        dispatch?.(tr.scrollIntoView());

        return true;
    },
);

class ImageBlockNodeView implements NodeView {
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
        this.dom.dataset.imageBlock = '';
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
            <ImageBlockView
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

export const imageBlockView = $view(
    imageBlockSchema.node,
    () => (node, view, getPos) => new ImageBlockNodeView(node, view, getPos),
);

export const imageBlock: MilkdownPlugin[] = [
    remarkImageBlock,
    imageBlockSchema,
    imageBlockView,
    insertImageBlockCommand,
].flat();
