import { Head } from '@inertiajs/react';
import type { PostSeo } from '@alsbury/blog/types';

/**
 * Canonical, Open Graph, X card, and BlogPosting JSON-LD for a Post. The
 * JSON-LD string arrives already encoded so it cannot close its script tag.
 */
export function PostSeoHead({ seo }: { seo: PostSeo }) {
    const og = seo.openGraph;

    return (
        <Head>
            <link head-key="canonical" rel="canonical" href={seo.canonical} />
            <meta head-key="og:type" property="og:type" content={og.type} />
            <meta head-key="og:title" property="og:title" content={og.title} />
            {og.description && (
                <meta
                    head-key="og:description"
                    property="og:description"
                    content={og.description}
                />
            )}
            <meta head-key="og:url" property="og:url" content={og.url} />
            <meta
                head-key="og:site_name"
                property="og:site_name"
                content={og.siteName}
            />
            <meta
                head-key="og:locale"
                property="og:locale"
                content={og.locale}
            />
            {og.publishedTime && (
                <meta
                    head-key="article:published_time"
                    property="article:published_time"
                    content={og.publishedTime}
                />
            )}
            {og.modifiedTime && (
                <meta
                    head-key="article:modified_time"
                    property="article:modified_time"
                    content={og.modifiedTime}
                />
            )}
            {og.tags.map((tag) => (
                <meta
                    key={tag}
                    head-key={`article:tag:${tag}`}
                    property="article:tag"
                    content={tag}
                />
            ))}
            {og.image && (
                <>
                    <meta
                        head-key="og:image"
                        property="og:image"
                        content={og.image.url}
                    />
                    <meta
                        head-key="og:image:width"
                        property="og:image:width"
                        content={String(og.image.width)}
                    />
                    <meta
                        head-key="og:image:height"
                        property="og:image:height"
                        content={String(og.image.height)}
                    />
                    <meta
                        head-key="og:image:type"
                        property="og:image:type"
                        content={og.image.type}
                    />
                    {og.image.alt && (
                        <meta
                            head-key="og:image:alt"
                            property="og:image:alt"
                            content={og.image.alt}
                        />
                    )}
                </>
            )}
            <meta
                head-key="twitter:card"
                name="twitter:card"
                content={seo.twitter.card}
            />
            {seo.twitter.site && (
                <meta
                    head-key="twitter:site"
                    name="twitter:site"
                    content={seo.twitter.site}
                />
            )}
            <script
                head-key="json-ld"
                type="application/ld+json"
                dangerouslySetInnerHTML={{ __html: seo.jsonLd }}
            />
        </Head>
    );
}
