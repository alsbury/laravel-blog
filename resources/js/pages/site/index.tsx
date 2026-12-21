import { Link, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import { cn } from '@/lib/utils';
import { BlogHiddenBanner } from '@alsbury/blog/components/BlogHiddenBanner';
import PaginationLinks from '@alsbury/blog/components/pagination-links';
import { useBlogRoute } from '@alsbury/blog/lib/routes';
import { useBlogSlots } from '@alsbury/blog/slots';
import type { Paginated, PostExcerpt, TagLink } from '@alsbury/blog/types';

type Props = {
    posts: Paginated<PostExcerpt>;
    tags: TagLink[];
    activeTag: TagLink | null;
    search: string;
};

export default function BlogIndex({ posts, tags, activeTag, search }: Props) {
    const [term, setTerm] = useState(search);
    const route = useBlogRoute();
    const { Head, IndexHero, PostFooter } = useBlogSlots();

    function submitSearch(event: FormEvent) {
        event.preventDefault();
        router.get(
            route('blog.index', undefined, { q: term.trim() || undefined }),
        );
    }

    const isFirstPage = posts.meta.current_page === 1;
    const featured = isFirstPage ? posts.data[0] : undefined;
    const rest = featured ? posts.data.slice(1) : posts.data;

    return (
        <>
            <Head page="index" tag={activeTag} />
            <BlogHiddenBanner />

            <IndexHero tag={activeTag} />

            <section>
                <div className="container-page py-12">
                    {!activeTag && (
                        <form
                            role="search"
                            onSubmit={submitSearch}
                            className="mb-8 flex max-w-xl border border-border bg-background focus-within:border-brand"
                        >
                            <label htmlFor="blog-search" className="sr-only">
                                Search posts
                            </label>
                            <input
                                id="blog-search"
                                type="search"
                                value={term}
                                onChange={(event) =>
                                    setTerm(event.target.value)
                                }
                                placeholder="Search posts"
                                className="min-h-11 flex-1 bg-transparent px-4 text-base outline-none"
                            />
                            <button
                                type="submit"
                                aria-label="Search"
                                className="px-4 text-brand"
                            >
                                <Search className="size-5" />
                            </button>
                        </form>
                    )}

                    {search !== '' && (
                        <p className="mb-8 text-muted-foreground">
                            {posts.meta.total}{' '}
                            {posts.meta.total === 1
                                ? 'Post matches'
                                : 'Posts match'}{' '}
                            “{search}”.{' '}
                            <Link
                                href={route('blog.index')}
                                className="link-underline text-ink"
                            >
                                Clear search
                            </Link>
                        </p>
                    )}

                    {tags.length > 0 && (
                        <div className="flex flex-wrap gap-2">
                            <FilterChip
                                href={route('blog.index')}
                                active={!activeTag}
                            >
                                All
                            </FilterChip>
                            {tags.map((tag) => (
                                <FilterChip
                                    key={tag.slug}
                                    href={route('blog.tag', tag.slug)}
                                    active={activeTag?.slug === tag.slug}
                                >
                                    {tag.name}
                                </FilterChip>
                            ))}
                        </div>
                    )}

                    {posts.data.length === 0 && search === '' && (
                        <p className="mt-12 text-lg text-muted-foreground">
                            Nothing published yet. Check back soon.
                        </p>
                    )}

                    {featured && (
                        <Link
                            href={route('blog.show', featured.slug)}
                            className="mt-12 block border border-brand/30 bg-card p-8 transition-colors hover:border-brand md:p-12"
                        >
                            <div className="flex items-center gap-3 text-xs font-medium tracking-[0.14em] text-brand uppercase">
                                <span>Featured</span>
                                {featured.tag && (
                                    <>
                                        <span className="h-1 w-1 rounded-full bg-brand" />
                                        <span className="text-muted-foreground">
                                            {featured.tag.name}
                                        </span>
                                    </>
                                )}
                            </div>
                            <h2 className="mt-6 max-w-3xl">{featured.title}</h2>
                            <p className="mt-5 max-w-2xl text-lg text-muted-foreground">
                                {featured.excerpt}
                            </p>
                            <div className="mt-8 text-sm text-muted-foreground">
                                {featured.author} · {featured.publishedOn} ·{' '}
                                {featured.readingTime}
                            </div>
                        </Link>
                    )}

                    {rest.length > 0 && (
                        <div className="mt-16 grid gap-8 md:grid-cols-3">
                            {rest.map((post) => (
                                <PostCard key={post.slug} post={post} />
                            ))}
                        </div>
                    )}

                    <PaginationLinks
                        links={posts.links}
                        previousLabel="← Newer"
                        nextLabel="Older →"
                        className="mt-16 items-center font-display text-lg tracking-[0.12em] uppercase"
                        linkClassName="link-underline text-brand"
                    />
                </div>
            </section>

            <PostFooter />
        </>
    );
}

function PostCard({ post }: { post: PostExcerpt }) {
    const route = useBlogRoute();

    return (
        <Link
            href={route('blog.show', post.slug)}
            className="group flex flex-col border border-brand/30 bg-card p-6 transition-colors hover:border-brand"
        >
            {post.tag && (
                <div className="text-xs font-medium tracking-[0.14em] text-brand uppercase">
                    {post.tag.name}
                </div>
            )}
            <h3 className="mt-4 text-xl">{post.title}</h3>
            <p className="mt-4 flex-1 text-sm text-muted-foreground">
                {post.excerpt}
            </p>
            <div className="mt-6 text-xs text-muted-foreground">
                {post.author} · {post.readingTime}
            </div>
        </Link>
    );
}

function FilterChip({
    href,
    active,
    children,
}: {
    href: string;
    active: boolean;
    children: ReactNode;
}) {
    return (
        <Link
            href={href}
            className={cn(
                'inline-flex min-h-11 items-center border px-4 py-2 font-display text-lg tracking-[0.12em] uppercase transition-colors',
                active
                    ? 'border-brand bg-brand text-black'
                    : 'border-border bg-background text-slate-deep hover:border-brand',
            )}
        >
            {children}
        </Link>
    );
}
