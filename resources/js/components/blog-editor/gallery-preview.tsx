import { ArrowLeft, ArrowRight } from 'lucide-react';
import { useRef, useState } from 'react';
import type { CSSProperties } from 'react';
import { galleryColumns } from '@alsbury/blog/lib/gallery-block';
import type { GallerySettings } from '@alsbury/blog/lib/gallery-block';

/**
 * A gallery laid out with the same classes the server renders on the public
 * Post, so the editor shows it as readers will see it.
 */
export function GalleryPreview({ settings }: { settings: GallerySettings }) {
    const track = useRef<HTMLDivElement>(null);
    const [aspects, setAspects] = useState<Record<string, number>>({});
    const isCarousel = settings.layout === 'carousel';

    function step(direction: number) {
        const element = track.current;

        if (!element) {
            return;
        }

        const atEnd =
            element.scrollLeft + element.clientWidth >= element.scrollWidth - 1;

        if (direction > 0 && atEnd) {
            element.scrollTo({ left: 0 });
        } else if (direction < 0 && element.scrollLeft <= 0) {
            element.scrollTo({ left: element.scrollWidth });
        } else {
            element.scrollBy({ left: direction * element.clientWidth });
        }
    }

    return (
        <figure
            className={`post-gallery post-gallery-${settings.layout} my-0!`}
            style={
                {
                    '--gallery-columns': galleryColumns(settings),
                } as CSSProperties
            }
        >
            <div ref={track} className="post-gallery-items">
                {settings.images.map((image, index) => (
                    <figure
                        key={`${image.url}-${index}`}
                        className="post-gallery-item"
                        style={
                            {
                                '--gallery-aspect': aspects[image.url] ?? 1,
                            } as CSSProperties
                        }
                    >
                        <img
                            src={image.url}
                            alt={image.alt}
                            onLoad={(event) => {
                                const { naturalWidth, naturalHeight } =
                                    event.currentTarget;

                                if (naturalHeight > 0) {
                                    setAspects((current) => ({
                                        ...current,
                                        [image.url]:
                                            naturalWidth / naturalHeight,
                                    }));
                                }
                            }}
                        />
                        {image.caption && (
                            <figcaption>{image.caption}</figcaption>
                        )}
                    </figure>
                ))}
            </div>
            {isCarousel && settings.images.length > 1 && (
                <div className="post-gallery-controls">
                    <button
                        type="button"
                        aria-label="Previous photo"
                        onClick={() => step(-1)}
                    >
                        <ArrowLeft className="size-4" />
                    </button>
                    <button
                        type="button"
                        aria-label="Next photo"
                        onClick={() => step(1)}
                    >
                        <ArrowRight className="size-4" />
                    </button>
                </div>
            )}
            {settings.caption && (
                <figcaption className="post-gallery-caption">
                    {settings.caption}
                </figcaption>
            )}
        </figure>
    );
}
