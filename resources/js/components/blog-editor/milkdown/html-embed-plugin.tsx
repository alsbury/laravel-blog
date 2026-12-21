import type { MilkdownPlugin } from '@milkdown/kit/ctx';
import type { Node as ProseNode } from '@milkdown/kit/prose/model';
import type { EditorView, NodeView } from '@milkdown/kit/prose/view';
import { $command, $nodeSchema, $remark, $view } from '@milkdown/kit/utils';
import { createRoot } from 'react-dom/client';
import type { Root } from 'react-dom/client';
import { HtmlEmbedView } from '@alsbury/blog/components/blog-editor/milkdown/html-embed-view';
import { HTML_EMBED_LANGUAGE } from '@alsbury/blog/lib/html-embed';

/**
 * The Milkdown plugin for HTML Embed Blocks: a fenced code block labelled
 * `embed:html` holding the provider's embed code. In the editor it is one
 * atomic block that shows the embed as the public Post will, and opens a
 * form to change its HTML.
 */

type MarkdownNode = {
    type: string;
    lang?: string | null;
    value?: string;
    children?: MarkdownNode[];
};

const HTML_EMBED_MDAST_TYPE = 'htmlEmbed';

function markHtmlEmbeds(node: MarkdownNode): void {
    for (const child of node.children ?? []) {
        if (child.type === 'code' && child.lang === HTML_EMBED_LANGUAGE) {
            child.type = HTML_EMBED_MDAST_TYPE;
        }

        markHtmlEmbeds(child);
    }
}

/**
 * Tells an HTML Embed Block's fenced code apart from other code while
 * parsing, before Milkdown's code block would claim it.
 */
export const remarkHtmlEmbed = $remark(
    'remarkHtmlEmbed',
    () => () => (tree: unknown) => markHtmlEmbeds(tree as MarkdownNode),
);

export const htmlEmbedSchema = $nodeSchema('html_embed', () => ({
    group: 'block',
    atom: true,
    selectable: true,
    draggable: true,
    isolating: true,
    marks: '',
    attrs: {
        html: { validate: 'string' },
    },
    parseDOM: [
        {
            tag: 'figure[data-html-embed-block]',
            getAttrs: (dom) => ({
                html: (dom as HTMLElement).dataset.html ?? '',
            }),
        },
    ],
    toDOM: (node) => [
        'figure',
        { 'data-html-embed-block': '', 'data-html': node.attrs.html },
    ],
    parseMarkdown: {
        match: ({ type }) => type === HTML_EMBED_MDAST_TYPE,
        runner: (state, node, type) => {
            state.addNode(type, {
                html: typeof node.value === 'string' ? node.value : '',
            });
        },
    },
    toMarkdown: {
        match: (node) => node.type.name === 'html_embed',
        runner: (state, node) => {
            state.addNode('code', undefined, node.attrs.html as string, {
                lang: HTML_EMBED_LANGUAGE,
            });
        },
    },
}));

/**
 * Inserts an HTML Embed Block with the given HTML after the top-level block
 * holding the cursor, so an embed never lands inside a list or quote. An
 * empty paragraph is replaced instead.
 */
export const insertHtmlEmbedCommand = $command(
    'InsertHtmlEmbed',
    (ctx) => (html?: string) => (state, dispatch) => {
        if (!html) {
            return false;
        }

        const embed = htmlEmbedSchema.type(ctx).create({ html });
        const { $from } = state.selection;
        const tr = state.tr;

        if ($from.depth === 0) {
            tr.replaceSelectionWith(embed);
        } else if (
            $from.node(1).type.name === 'paragraph' &&
            $from.node(1).content.size === 0
        ) {
            tr.replaceWith($from.before(1), $from.after(1), embed);
        } else {
            tr.insert($from.after(1), embed);
        }

        dispatch?.(tr.scrollIntoView());

        return true;
    },
);

class HtmlEmbedNodeView implements NodeView {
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
        this.dom.dataset.htmlEmbedBlock = '';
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
            <HtmlEmbedView
                html={this.node.attrs.html as string}
                selected={this.selected}
                editable={this.view.editable}
                onChange={(html) => this.setHtml(html)}
                onRemove={() => this.remove()}
            />,
        );
    }

    private setHtml(html: string): void {
        const position = this.getPos();

        if (position === undefined) {
            return;
        }

        this.view.dispatch(
            this.view.state.tr.setNodeAttribute(position, 'html', html),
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

export const htmlEmbedView = $view(
    htmlEmbedSchema.node,
    () => (node, view, getPos) => new HtmlEmbedNodeView(node, view, getPos),
);

export const htmlEmbed: MilkdownPlugin[] = [
    remarkHtmlEmbed,
    htmlEmbedSchema,
    htmlEmbedView,
    insertHtmlEmbedCommand,
].flat();
