/**
 * The client-side twin of an HTML Embed Block: a fenced code block labelled
 * `embed:html` holding the provider's embed code. The server stays the judge:
 * an empty block shows as code.
 */
export const HTML_EMBED_LANGUAGE = 'embed:html';

export type HtmlEmbedReading =
    | { ok: true; html: string }
    | { ok: false; html: string; problem: string };

export function readHtmlEmbed(html: string): HtmlEmbedReading {
    const trimmed = html.trim();

    if (trimmed === '') {
        return {
            ok: false,
            html: trimmed,
            problem: 'it needs the embed HTML.',
        };
    }

    return { ok: true, html: trimmed };
}
