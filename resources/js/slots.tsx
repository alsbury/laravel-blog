import { Head } from '@inertiajs/react';
import { createContext, useContext } from 'react';
import type { ComponentType, ReactNode } from 'react';
import type { TagLink } from '@alsbury/blog/types';

/**
 * What the public pages pass to the Head slot: the Blog index, optionally
 * filtered by a Tag, or one Post.
 */
export type BlogHeadProps =
    | { page: 'index'; tag: TagLink | null }
    | { page: 'post'; title: string; description: string; robots?: string };

/**
 * The parts of the public pages that belong to the site rather than the
 * Blog. A site supplies its own with BlogSlotsProvider; anything it leaves
 * out falls back to a plain default.
 */
export type BlogSlots = {
    /** The page title and meta tags. */
    Head: ComponentType<BlogHeadProps>;
    /** The heading above the list of Posts. */
    IndexHero: ComponentType<{ tag: TagLink | null }>;
    /** Shown after the list of Posts and after each Post, such as a call to action. */
    PostFooter: ComponentType;
};

function DefaultHead(props: BlogHeadProps) {
    const title =
        props.page === 'post'
            ? props.title
            : props.tag
              ? `${props.tag.name}: Blog`
              : 'Blog';

    return (
        <Head title={title}>
            {props.page === 'post' && (
                <meta
                    head-key="description"
                    name="description"
                    content={props.description}
                />
            )}
            {props.page === 'post' && props.robots && (
                <meta head-key="robots" name="robots" content={props.robots} />
            )}
        </Head>
    );
}

function DefaultIndexHero({ tag }: { tag: TagLink | null }) {
    return (
        <section className="border-b border-border">
            <div className="mx-auto max-w-5xl px-6 py-16">
                <h1 className="text-4xl font-semibold tracking-tight">
                    {tag ? `Blog · ${tag.name}` : 'Blog'}
                </h1>
            </div>
        </section>
    );
}

function DefaultPostFooter() {
    return null;
}

const defaultSlots: BlogSlots = {
    Head: DefaultHead,
    IndexHero: DefaultIndexHero,
    PostFooter: DefaultPostFooter,
};

const BlogSlotsContext = createContext<BlogSlots>(defaultSlots);

export function BlogSlotsProvider({
    slots,
    children,
}: {
    slots: Partial<BlogSlots>;
    children: ReactNode;
}) {
    return (
        <BlogSlotsContext.Provider value={{ ...defaultSlots, ...slots }}>
            {children}
        </BlogSlotsContext.Provider>
    );
}

export function useBlogSlots(): BlogSlots {
    return useContext(BlogSlotsContext);
}
