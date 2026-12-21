import { useEffect, useRef } from 'react';
import type { MouseEvent } from 'react';

/**
 * Move a Gallery Block's carousel one image back or forward when one of its
 * arrow buttons is pressed. Without script the carousel still scrolls.
 */
function scrollGallery(event: MouseEvent<HTMLDivElement>) {
    const target = event.target;
    const button =
        target instanceof Element
            ? target.closest<HTMLElement>('[data-gallery-scroll]')
            : null;
    const track = button
        ?.closest('.post-gallery')
        ?.querySelector<HTMLElement>('.post-gallery-items');

    if (!button || !track) {
        return;
    }

    const direction = Number(button.dataset.galleryScroll);
    const atEnd = track.scrollLeft + track.clientWidth >= track.scrollWidth - 1;
    const atStart = track.scrollLeft <= 0;

    if (direction > 0 && atEnd) {
        track.scrollTo({ left: 0 });
    } else if (direction < 0 && atStart) {
        track.scrollTo({ left: track.scrollWidth });
    } else {
        track.scrollBy({ left: direction * track.clientWidth });
    }
}

/**
 * Put each Embed Block's HTML into the page and run its scripts. The server
 * wraps the HTML in a template so nothing in it runs until now, and scripts
 * are recreated because a script added as markup never runs.
 */
function mountHtmlEmbeds(container: HTMLElement) {
    container
        .querySelectorAll<HTMLTemplateElement>('template[data-html-embed]')
        .forEach((template) => {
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

            template.replaceWith(embed);
        });
}

/**
 * A Post body rendered by the server, styled for reading. Shared by the
 * public Post page and the editor preview so the two always match.
 */
export function PostBody({ html }: { html: string }) {
    const body = useRef<HTMLDivElement>(null);

    useEffect(() => {
        if (body.current) {
            mountHtmlEmbeds(body.current);
        }
    }, [html]);

    return (
        <div
            ref={body}
            className="prose prose-lg max-w-none prose-blog"
            onClick={scrollGallery}
            dangerouslySetInnerHTML={{ __html: html }}
        />
    );
}
