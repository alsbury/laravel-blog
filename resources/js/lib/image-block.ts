import { parse, stringify } from 'yaml';

/**
 * The client-side twin of App\Support\ImageBlock: reads and writes an Image
 * Block's YAML settings, so the editor can preview an image as the public
 * Post renders it. The server stays the judge: saving a Post re-checks
 * every Image Block and that the url is an upload.
 */
export const IMAGE_BLOCK_LANGUAGE = 'embed:image';

export const IMAGE_SETTING_KEYS = ['url', 'alt', 'caption'] as const;

export type ImageSettings = {
    url: string;
    alt: string;
    caption: string;
};

export type ImageBlockReading =
    | { ok: true; settings: ImageSettings }
    | { ok: false; settings: ImageSettings; problem: string };

export const EMPTY_IMAGE_SETTINGS: ImageSettings = {
    url: '',
    alt: '',
    caption: '',
};

class ImageBlockProblem extends Error {}

function text(value: unknown, key: string): string {
    if (value === null || value === undefined) {
        return '';
    }

    if (typeof value !== 'string' && typeof value !== 'number') {
        throw new ImageBlockProblem(`its ${key} must be plain text.`);
    }

    return String(value).trim();
}

function isRecord(value: unknown): value is Record<string, unknown> {
    return value !== null && typeof value === 'object' && !Array.isArray(value);
}

export function imageProblem(settings: ImageSettings): string | null {
    if (settings.url === '') {
        return 'it needs a url.';
    }

    return null;
}

/**
 * Read an Image Block's YAML settings. Settings that cannot be read still
 * give back whatever they hold, so they can be fixed in the editor.
 */
export function readImageBlock(yamlText: string): ImageBlockReading {
    const settings: ImageSettings = { ...EMPTY_IMAGE_SETTINGS };
    let values: unknown;

    try {
        values = parse(yamlText);
    } catch (error) {
        const reason = error instanceof Error ? error.message : String(error);

        return {
            ok: false,
            settings,
            problem: `its settings are not valid YAML (${reason}).`,
        };
    }

    if (!isRecord(values)) {
        return {
            ok: false,
            settings,
            problem:
                'it needs settings written as "key: value" lines, starting with url.',
        };
    }

    try {
        settings.url = text(values.url, 'url');
        settings.alt = text(values.alt, 'alt');
        settings.caption = text(values.caption, 'caption');
    } catch (error) {
        if (error instanceof ImageBlockProblem) {
            return { ok: false, settings, problem: error.message };
        }

        throw error;
    }

    const unknown = Object.keys(values).find(
        (key) => !(IMAGE_SETTING_KEYS as readonly string[]).includes(key),
    );

    if (unknown !== undefined) {
        return {
            ok: false,
            settings,
            problem: `"${unknown}" is not an image setting. Use only ${IMAGE_SETTING_KEYS.join(', ')}.`,
        };
    }

    const problem = imageProblem(settings);

    return problem === null
        ? { ok: true, settings }
        : { ok: false, settings, problem };
}

/**
 * Write settings as the YAML body of an Image Block, leaving out empty
 * optional values.
 */
export function imageSettingsToYaml(settings: ImageSettings): string {
    const values: Record<string, string> = { url: settings.url.trim() };

    if (settings.alt.trim() !== '') {
        values.alt = settings.alt.trim();
    }

    if (settings.caption.trim() !== '') {
        values.caption = settings.caption.trim();
    }

    return stringify(values, { lineWidth: 0 }).trimEnd();
}

/**
 * YAML for a Markdown image, so an old ![alt](url) can open as an Image
 * Block in the rich editor.
 */
export function markdownImageToYaml(
    url: string,
    alt: string,
    title?: string | null,
): string {
    return imageSettingsToYaml({
        url,
        alt,
        caption: title ?? '',
    });
}
