import { parse, stringify } from 'yaml';

/**
 * The client-side twin of App\Support\VideoEmbed: reads and writes a Video
 * Block's YAML settings and finds the player to show for them, so the
 * editor can preview a Video Block exactly as the public Post renders it.
 * The server stays the judge: saving a Post re-checks every Video Block.
 */
export const VIDEO_BLOCK_LANGUAGE = 'embed:video';

export const VIDEO_SETTING_KEYS = ['url', 'title', 'caption', 'start'] as const;

export type VideoSettings = {
    url: string;
    title: string;
    caption: string;
    start: string;
};

export type VideoEmbed = {
    provider: 'youtube' | 'vimeo';
    videoId: string;
    title: string;
    caption: string | null;
    startSeconds: number | null;
    embedUrl: string;
};

export type VideoBlockReading =
    | { ok: true; settings: VideoSettings; embed: VideoEmbed }
    | { ok: false; settings: VideoSettings; problem: string };

const YOUTUBE_ID = /^[A-Za-z0-9_-]{11}$/;
const YOUTUBE_HOSTS = [
    'youtube.com',
    'www.youtube.com',
    'm.youtube.com',
    'youtube-nocookie.com',
    'www.youtube-nocookie.com',
];
const VIMEO_HOSTS = ['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'];

export const EMPTY_VIDEO_SETTINGS: VideoSettings = {
    url: '',
    title: '',
    caption: '',
    start: '',
};

class VideoBlockProblem extends Error {}

function text(value: unknown, key: string): string {
    if (value === null || value === undefined) {
        return '';
    }

    if (typeof value !== 'string' && typeof value !== 'number') {
        throw new VideoBlockProblem(`its ${key} must be plain text.`);
    }

    return String(value).trim();
}

/**
 * A start time given as seconds (90) or as minutes and seconds (1:30, 1:02:03).
 */
function seconds(value: string): number {
    const match = value.trim().match(/^(?:(\d+):)?(\d{1,2}):(\d{2})$|^(\d+)$/);

    if (!match) {
        throw new VideoBlockProblem(
            'its start must be seconds (90) or minutes and seconds (1:30).',
        );
    }

    if (match[4] !== undefined) {
        return Number(match[4]);
    }

    return (
        Number(match[1] ?? 0) * 3600 + Number(match[2]) * 60 + Number(match[3])
    );
}

/**
 * A start time from a YouTube share link's t parameter: 90, 90s or 1m30s.
 */
function secondsFromLinkTime(time: string): number | null {
    const match = time.match(/^(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s?)?$/);

    if (!match || time === '') {
        return null;
    }

    return (
        Number(match[1] ?? 0) * 3600 +
        Number(match[2] ?? 0) * 60 +
        Number(match[3] ?? 0)
    );
}

function embedFromUrl(
    url: string,
    title: string,
    caption: string | null,
    startSeconds: number | null,
): VideoEmbed {
    let parsed: URL;

    try {
        parsed = new URL(url);
    } catch {
        throw new VideoBlockProblem(
            `the url must be a YouTube or Vimeo link: ${url}`,
        );
    }

    const host = parsed.hostname.toLowerCase();
    const segments = parsed.pathname.split('/').filter((part) => part !== '');

    if (!['http:', 'https:'].includes(parsed.protocol)) {
        throw new VideoBlockProblem(
            `the url must be a YouTube or Vimeo link: ${url}`,
        );
    }

    if (host === 'youtu.be' || YOUTUBE_HOSTS.includes(host)) {
        let videoId: string | null = null;

        if (host === 'youtu.be') {
            videoId = segments[0] ?? null;
        } else if (segments[0] === 'watch') {
            videoId = parsed.searchParams.get('v');
        } else if (['embed', 'shorts', 'live'].includes(segments[0] ?? '')) {
            videoId = segments[1] ?? null;
        }

        if (videoId === null || !YOUTUBE_ID.test(videoId)) {
            throw new VideoBlockProblem(
                `the url is not a link to a YouTube video: ${url}`,
            );
        }

        const linkTime = parsed.searchParams.get('t');
        const start =
            startSeconds ??
            (linkTime === null ? null : secondsFromLinkTime(linkTime));

        return {
            provider: 'youtube',
            videoId,
            title,
            caption,
            startSeconds: start,
            embedUrl: `https://www.youtube-nocookie.com/embed/${videoId}${start === null ? '' : `?start=${start}`}`,
        };
    }

    if (VIMEO_HOSTS.includes(host)) {
        if (host === 'player.vimeo.com' && segments[0] === 'video') {
            segments.shift();
        }

        const videoId = segments[0] ?? '';
        const privacyHash = segments[1] ?? parsed.searchParams.get('h');

        if (
            !/^\d+$/.test(videoId) ||
            (privacyHash !== null && !/^[A-Za-z0-9]+$/.test(privacyHash))
        ) {
            throw new VideoBlockProblem(
                `the url is not a link to a Vimeo video: ${url}`,
            );
        }

        const query = new URLSearchParams({
            ...(privacyHash ? { h: privacyHash } : {}),
            dnt: '1',
        });

        return {
            provider: 'vimeo',
            videoId,
            title,
            caption,
            startSeconds,
            embedUrl: `https://player.vimeo.com/video/${videoId}?${query}${startSeconds === null ? '' : `#t=${startSeconds}s`}`,
        };
    }

    throw new VideoBlockProblem(
        `the url must be a YouTube or Vimeo link: ${url}`,
    );
}

/**
 * The player for a Video Block's settings, or what is wrong with them.
 */
export function readVideoSettings(settings: VideoSettings): VideoBlockReading {
    try {
        if (settings.url.trim() === '') {
            throw new VideoBlockProblem('it needs a url.');
        }

        if (settings.title.trim() === '') {
            throw new VideoBlockProblem('it needs a title.');
        }

        const embed = embedFromUrl(
            settings.url.trim(),
            settings.title.trim(),
            settings.caption.trim() === '' ? null : settings.caption.trim(),
            settings.start.trim() === '' ? null : seconds(settings.start),
        );

        return { ok: true, settings, embed };
    } catch (error) {
        if (error instanceof VideoBlockProblem) {
            return { ok: false, settings, problem: error.message };
        }

        throw error;
    }
}

/**
 * Read a Video Block's YAML settings. Settings that cannot be read still
 * give back whatever fields they hold, so they can be fixed in the editor.
 */
export function readVideoBlock(yamlText: string): VideoBlockReading {
    let values: unknown;

    try {
        values = parse(yamlText);
    } catch (error) {
        const reason = error instanceof Error ? error.message : String(error);

        return {
            ok: false,
            settings: { ...EMPTY_VIDEO_SETTINGS },
            problem: `its settings are not valid YAML (${reason}).`,
        };
    }

    if (
        values === null ||
        typeof values !== 'object' ||
        Array.isArray(values)
    ) {
        return {
            ok: false,
            settings: { ...EMPTY_VIDEO_SETTINGS },
            problem:
                'it needs settings written as "key: value" lines, starting with url and title.',
        };
    }

    const record = values as Record<string, unknown>;
    const settings = { ...EMPTY_VIDEO_SETTINGS };

    try {
        for (const key of VIDEO_SETTING_KEYS) {
            settings[key] = text(record[key], key);
        }
    } catch (error) {
        if (error instanceof VideoBlockProblem) {
            return { ok: false, settings, problem: error.message };
        }

        throw error;
    }

    const unknown = Object.keys(record).find(
        (key) => !(VIDEO_SETTING_KEYS as readonly string[]).includes(key),
    );

    if (unknown !== undefined) {
        return {
            ok: false,
            settings,
            problem: `"${unknown}" is not a video setting. Use only ${VIDEO_SETTING_KEYS.join(', ')}.`,
        };
    }

    return readVideoSettings(settings);
}

/**
 * Write settings as the YAML body of a Video Block, leaving out empty ones.
 * A start given in whole seconds is written as a number.
 */
export function videoSettingsToYaml(settings: VideoSettings): string {
    const values: Record<string, string | number> = {};

    for (const key of VIDEO_SETTING_KEYS) {
        const value = settings[key].trim();

        if (value !== '') {
            values[key] =
                key === 'start' && /^\d+$/.test(value) ? Number(value) : value;
        }
    }

    return stringify(values, { lineWidth: 0 }).trimEnd();
}
