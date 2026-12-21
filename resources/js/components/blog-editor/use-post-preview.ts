import { useHttp } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { useBlogRoute } from '@alsbury/blog/lib/routes';

const DEBOUNCE_MS = 400;

type PreviewResponse = {
    html: string;
    imagesMissingAlt: number;
    imageMarkers: number;
};

/**
 * Renders the body through the same server renderer as the public Post,
 * about 400 ms after typing stops. The server also counts Inline Images
 * missing alt text, so the publish checklist and the publish rule agree,
 * and the image markers left in the body. `imagesMissingAlt` is null
 * until the first response arrives.
 */
export function usePostPreview(body: string) {
    const [result, setResult] = useState<{
        html: string;
        imagesMissingAlt: number | null;
        imageMarkers: number;
    }>({ html: '', imagesMissingAlt: null, imageMarkers: 0 });
    const http = useHttp<{ body: string }, PreviewResponse>({ body });
    const previewUrl = useBlogRoute()('posts.preview');

    useEffect(() => {
        http.setData('body', body);
        const timer = window.setTimeout(() => {
            http.post(previewUrl, {
                onSuccess: (response) => setResult(response),
            });
        }, DEBOUNCE_MS);

        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [body]);

    return { ...result, processing: http.processing };
}
