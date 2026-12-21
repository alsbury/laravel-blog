import { useHttp } from '@inertiajs/react';
import { useState } from 'react';
import { useBlogRoute } from '@alsbury/blog/lib/routes';

export type UploadedImage = {
    id: number;
    uuid: string;
    url: string;
    width: number;
    height: number;
};

export type UploadStage = 'preparing' | 'uploading' | 'resizing';

export const ACCEPTED_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

type PresignResponse = {
    url: string;
    key: string;
    method: string;
    headers: Record<string, string>;
};

/**
 * Presign, PUT straight to the bucket, then ask the server to check and
 * resize. Resolves with the stored image, or null with `error` set.
 */
export function usePostImageUpload() {
    const [stage, setStage] = useState<UploadStage | null>(null);
    const [error, setError] = useState<string | null>(null);
    const route = useBlogRoute();
    const presignHttp = useHttp<{ content_type: string }, PresignResponse>({
        content_type: '',
    });
    const completeHttp = useHttp<
        { key: string; purpose: 'inline' | 'featured' | 'social' },
        UploadedImage
    >({ key: '', purpose: 'inline' });

    async function upload(
        file: File,
        purpose: 'inline' | 'featured' | 'social',
    ): Promise<UploadedImage | null> {
        setError(null);

        if (!ACCEPTED_IMAGE_TYPES.includes(file.type)) {
            setError('Upload a JPEG, PNG, or WebP image.');

            return null;
        }

        try {
            setStage('preparing');
            presignHttp.transform(() => ({ content_type: file.type }));
            const signed = await presignHttp.post(route('images.presign'));

            if (!signed?.url) {
                setError(
                    presignHttp.errors.content_type ??
                        'The upload could not be prepared.',
                );

                return null;
            }

            setStage('uploading');
            const stored = await fetch(signed.url, {
                method: signed.method,
                body: file,
                headers: signed.headers,
            });

            if (!stored.ok) {
                setError('The image could not be stored. Please try again.');

                return null;
            }

            setStage('resizing');
            completeHttp.transform(() => ({ key: signed.key, purpose }));
            const image = await completeHttp.post(route('images.complete'));

            if (!image?.url) {
                setError(
                    completeHttp.errors.key ??
                        'The image could not be processed.',
                );

                return null;
            }

            return image;
        } catch (caught) {
            const blocked =
                caught instanceof TypeError &&
                /failed to fetch/i.test(caught.message);

            setError(
                blocked
                    ? 'Upload blocked by the bucket’s CORS rule. Allow PUT from this site, then try again.'
                    : (completeHttp.errors.key ??
                          presignHttp.errors.content_type ??
                          'The upload could not be completed. Please try again.'),
            );

            return null;
        } finally {
            setStage(null);
        }
    }

    return { upload, stage, error, clearError: () => setError(null) };
}
