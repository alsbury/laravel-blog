import { parse, stringify } from 'yaml';

/**
 * The client-side twin of App\Support\GalleryBlock: reads and writes a
 * Gallery Block's YAML settings, so the editor can preview a gallery as the
 * public Post renders it. The server stays the judge: saving a Post
 * re-checks every Gallery Block and that each image is an upload.
 */
export const GALLERY_BLOCK_LANGUAGE = 'embed:gallery';

export const GALLERY_SETTING_KEYS = [
    'layout',
    'columns',
    'caption',
    'images',
] as const;

export const GALLERY_IMAGE_KEYS = ['url', 'alt', 'caption'] as const;

export const GALLERY_LAYOUTS = [
    {
        value: 'side-by-side',
        label: 'Side by side',
        description: 'One row, every photo the same height.',
    },
    {
        value: 'grid',
        label: 'Grid',
        description: 'Square tiles in even columns.',
    },
    {
        value: 'masonry',
        label: 'Masonry',
        description: 'Columns of uncropped photos.',
    },
    {
        value: 'carousel',
        label: 'Carousel',
        description: 'One photo at a time, swiped or clicked through.',
    },
] as const;

export type GalleryLayout = (typeof GALLERY_LAYOUTS)[number]['value'];

export const COLUMN_LAYOUTS: GalleryLayout[] = ['grid', 'masonry'];

export const MIN_COLUMNS = 2;

export const MAX_COLUMNS = 4;

export const MAX_GALLERY_IMAGES = 30;

export type GalleryImage = {
    url: string;
    alt: string;
    caption: string;
};

export type GallerySettings = {
    layout: GalleryLayout;
    /** Null when left to the default: three, or fewer for fewer images. */
    columns: number | null;
    caption: string;
    images: GalleryImage[];
};

export type GalleryBlockReading =
    | { ok: true; settings: GallerySettings }
    | { ok: false; settings: GallerySettings; problem: string };

export const EMPTY_GALLERY_SETTINGS: GallerySettings = {
    layout: 'grid',
    columns: null,
    caption: '',
    images: [],
};

class GalleryBlockProblem extends Error {}

function text(value: unknown, key: string, owner = 'its'): string {
    if (value === null || value === undefined) {
        return '';
    }

    if (typeof value !== 'string' && typeof value !== 'number') {
        throw new GalleryBlockProblem(`${owner} ${key} must be plain text.`);
    }

    return String(value).trim();
}

function isRecord(value: unknown): value is Record<string, unknown> {
    return value !== null && typeof value === 'object' && !Array.isArray(value);
}

/**
 * The columns a gallery shows: as set, or three (fewer for fewer images).
 */
export function galleryColumns(settings: GallerySettings): number {
    return (
        settings.columns ??
        Math.max(MIN_COLUMNS, Math.min(3, settings.images.length))
    );
}

/**
 * What is wrong with gallery settings, if anything.
 */
export function galleryProblem(settings: GallerySettings): string | null {
    if (!GALLERY_LAYOUTS.some((layout) => layout.value === settings.layout)) {
        return `"${settings.layout}" is not a gallery layout. Use one of ${GALLERY_LAYOUTS.map((layout) => layout.value).join(', ')}.`;
    }

    if (settings.images.length === 0) {
        return 'it needs a list of images, each with a url and alt text.';
    }

    if (settings.images.length > MAX_GALLERY_IMAGES) {
        return `it can hold at most ${MAX_GALLERY_IMAGES} images.`;
    }

    const noUrl = settings.images.findIndex((image) => image.url === '');

    if (noUrl !== -1) {
        return `image ${noUrl + 1} needs a url.`;
    }

    if (
        settings.columns !== null &&
        (!Number.isInteger(settings.columns) ||
            settings.columns < MIN_COLUMNS ||
            settings.columns > MAX_COLUMNS)
    ) {
        return `its columns must be a number from ${MIN_COLUMNS} to ${MAX_COLUMNS}.`;
    }

    return null;
}

function readImages(value: unknown): GalleryImage[] {
    if (!Array.isArray(value)) {
        return [];
    }

    return value.map((image, index) => {
        const owner = `image ${index + 1}'s`;

        if (!isRecord(image)) {
            throw new GalleryBlockProblem(
                `image ${index + 1} needs "key: value" settings, starting with url.`,
            );
        }

        const unknown = Object.keys(image).find(
            (key) => !(GALLERY_IMAGE_KEYS as readonly string[]).includes(key),
        );

        if (unknown !== undefined) {
            throw new GalleryBlockProblem(
                `image ${index + 1}: "${unknown}" is not an image setting. Use only ${GALLERY_IMAGE_KEYS.join(', ')}.`,
            );
        }

        return {
            url: text(image.url, 'url', owner),
            alt: text(image.alt, 'alt', owner),
            caption: text(image.caption, 'caption', owner),
        };
    });
}

/**
 * Read a Gallery Block's YAML settings. Settings that cannot be read still
 * give back whatever they hold, so they can be fixed in the editor.
 */
export function readGalleryBlock(yamlText: string): GalleryBlockReading {
    const settings: GallerySettings = { ...EMPTY_GALLERY_SETTINGS, images: [] };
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
                'it needs settings written as "key: value" lines, with a list of images.',
        };
    }

    try {
        settings.layout = (text(values.layout, 'layout') ||
            'grid') as GalleryLayout;
        settings.caption = text(values.caption, 'caption');
        settings.images = readImages(values.images);

        if (values.columns !== null && values.columns !== undefined) {
            if (typeof values.columns !== 'number') {
                throw new GalleryBlockProblem(
                    `its columns must be a number from ${MIN_COLUMNS} to ${MAX_COLUMNS}.`,
                );
            }

            settings.columns = values.columns;
        }
    } catch (error) {
        if (error instanceof GalleryBlockProblem) {
            return { ok: false, settings, problem: error.message };
        }

        throw error;
    }

    const unknown = Object.keys(values).find(
        (key) => !(GALLERY_SETTING_KEYS as readonly string[]).includes(key),
    );

    if (unknown !== undefined) {
        return {
            ok: false,
            settings,
            problem: `"${unknown}" is not a gallery setting. Use only ${GALLERY_SETTING_KEYS.join(', ')}.`,
        };
    }

    const problem = galleryProblem(settings);

    return problem === null
        ? { ok: true, settings }
        : { ok: false, settings, problem };
}

/**
 * Write settings as the YAML body of a Gallery Block, leaving out empty
 * values, and columns for layouts that have none.
 */
export function gallerySettingsToYaml(settings: GallerySettings): string {
    const values: Record<string, unknown> = { layout: settings.layout };

    if (settings.columns !== null && COLUMN_LAYOUTS.includes(settings.layout)) {
        values.columns = settings.columns;
    }

    if (settings.caption.trim() !== '') {
        values.caption = settings.caption.trim();
    }

    values.images = settings.images.map((image) => {
        const entry: Record<string, string> = { url: image.url.trim() };

        for (const key of ['alt', 'caption'] as const) {
            if (image[key].trim() !== '') {
                entry[key] = image[key].trim();
            }
        }

        return entry;
    });

    return stringify(values, { lineWidth: 0 }).trimEnd();
}
