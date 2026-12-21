import { CodeXml, Pencil, Trash2 } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { HtmlEmbedDialog } from '@alsbury/blog/components/blog-editor/html-embed-dialog';
import { readHtmlEmbed } from '@alsbury/blog/lib/html-embed';

/**
 * Put embed HTML into the preview and recreate its scripts, matching the
 * public Post.
 */
function mountEmbedHtml(container: HTMLElement, html: string): void {
    const template = document.createElement('template');
    template.innerHTML = html;
    const embed = template.content.cloneNode(true) as DocumentFragment;

    embed.querySelectorAll('script').forEach((inert) => {
        const script = document.createElement('script');

        for (const attribute of Array.from(inert.attributes)) {
            script.setAttribute(attribute.name, attribute.value);
        }

        if (!inert.hasAttribute('async')) {
            script.async = false;
        }

        script.text = inert.text;
        inert.replaceWith(script);
    });

    container.replaceChildren(embed);
}

/**
 * An HTML Embed Block inside the editor: the embed as the public Post shows
 * it, or what is wrong with it, with buttons to edit or remove it.
 */
export function HtmlEmbedView({
    html,
    selected,
    editable,
    onChange,
    onRemove,
}: {
    html: string;
    selected: boolean;
    editable: boolean;
    onChange: (html: string) => void;
    onRemove: () => void;
}) {
    const reading = useMemo(() => readHtmlEmbed(html), [html]);
    const preview = useRef<HTMLDivElement>(null);
    const [editing, setEditing] = useState(false);

    useEffect(() => {
        if (!reading.ok || !preview.current) {
            return;
        }

        mountEmbedHtml(preview.current, reading.html);
    }, [reading]);

    return (
        <figure
            className={cn(
                'not-prose my-6 overflow-hidden rounded-lg border bg-card',
                selected && 'ring-2 ring-ring',
            )}
        >
            <div className="flex items-center gap-2 border-b px-3 py-1.5 text-xs text-muted-foreground">
                <CodeXml className="size-4" />
                <span className="flex-1 truncate">HTML embed</span>
                {editable && (
                    <>
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            onClick={() => setEditing(true)}
                        >
                            <Pencil /> Edit
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            aria-label="Remove embed"
                            onClick={onRemove}
                        >
                            <Trash2 />
                        </Button>
                    </>
                )}
            </div>

            {reading.ok ? (
                <div ref={preview} className="html-embed p-3" />
            ) : (
                <div className="grid gap-2 p-4 text-sm">
                    <p className="text-destructive">
                        This embed will show as code until it is fixed:{' '}
                        {reading.problem}
                    </p>
                    <pre className="overflow-x-auto rounded bg-muted p-2 font-mono text-xs">
                        {html}
                    </pre>
                </div>
            )}

            {editing && (
                <HtmlEmbedDialog
                    title="Edit embed"
                    html={reading.html}
                    problem={reading.ok ? undefined : reading.problem}
                    onClose={() => setEditing(false)}
                    onSave={onChange}
                />
            )}
        </figure>
    );
}
