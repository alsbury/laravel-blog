import { Link, usePage } from '@inertiajs/react';
import { RestoreRevisionButton } from '@alsbury/blog/components/blog-editor/restore-revision-button';
import { BlogHiddenBanner } from '@alsbury/blog/components/BlogHiddenBanner';
import { PostBody } from '@alsbury/blog/components/PostBody';
import { PostSeoHead } from '@alsbury/blog/components/PostSeoHead';
import { useBlogRoute } from '@alsbury/blog/lib/routes';
import { useBlogSlots } from '@alsbury/blog/slots';
import type {
    AuthorProfile,
    PostDetail,
    PostRevisionPreview,
    PostSeo,
    PostExcerpt,
    TagLink,
} from '@alsbury/blog/types';

export default function BlogShow({
    post,
    isPreview,
    related,
    seo,
    revision,
}: {
    post: PostDetail;
    isPreview: boolean;
    related: PostExcerpt[];
    seo: PostSeo;
    revision?: PostRevisionPreview;
}) {
    const { errors } = usePage().props;
    const route = useBlogRoute();
    const { Head, PostFooter } = useBlogSlots();
    const initials = post.author
        .split(' ')
        .map((name) => name[0])
        .join('');

    return (
        <>
            <Head
                page="post"
                title={post.title}
                description={seo.description ?? ''}
                robots={isPreview ? 'noindex, nofollow' : seo.robots}
            />
            <PostSeoHead seo={seo} />
            <BlogHiddenBanner />

            {revision && (
                <div className="flex flex-wrap items-center justify-center gap-3 border-b border-brand bg-brand-soft px-4 py-2 text-center text-sm text-ink">
                    <span>
                        Revision from {revision.savedAt}, not the current Post.
                    </span>
                    {revision.canRestore && (
                        <RestoreRevisionButton
                            postId={revision.postId}
                            revisionId={revision.id}
                            isScheduledOrPublished={
                                revision.isScheduledOrPublished
                            }
                        />
                    )}
                    {errors.revision && (
                        <p className="w-full text-destructive">
                            {errors.revision}
                        </p>
                    )}
                </div>
            )}

            {isPreview && !revision && (
                <div className="border-b border-brand bg-brand-soft px-4 py-2 text-center text-sm text-ink">
                    Preview: not published yet.
                </div>
            )}

            <article>
                <header className="relative overflow-hidden border-b border-border">
                    {post.featuredImage && (
                        <>
                            <img
                                src={post.featuredImage.url}
                                srcSet={post.featuredImage.srcset}
                                sizes={post.featuredImage.sizes}
                                alt={post.featuredImage.alt ?? ''}
                                className="absolute inset-0 size-full object-cover opacity-75"
                            />
                            <div className="absolute inset-0 bg-linear-to-b from-black/80 via-black/55 to-black" />
                        </>
                    )}
                    <div className="relative z-10 container-page py-20 md:py-28">
                        <Link
                            href={route('blog.index')}
                            className="link-underline text-sm text-muted-foreground"
                        >
                            ← All posts
                        </Link>
                        {post.tags.length > 0 && (
                            <div className="mt-6 lg:hidden">
                                <PostTags tags={post.tags} />
                            </div>
                        )}
                        <h1 className="mt-6 max-w-4xl">{post.title}</h1>
                        <div className="mt-8 flex flex-wrap items-center gap-4 text-sm text-muted-foreground">
                            <div className="lg:hidden">
                                <AuthorByline post={post} initials={initials} />
                            </div>
                            <span className="h-1 w-1 rounded-full bg-muted-foreground/50 lg:hidden" />
                            <span>{post.publishedOn}</span>
                            <span className="h-1 w-1 rounded-full bg-muted-foreground/50" />
                            <span>{post.readingTime}</span>
                            {post.lastUpdatedOn && (
                                <>
                                    <span className="h-1 w-1 rounded-full bg-muted-foreground/50" />
                                    <span>Updated {post.lastUpdatedOn}</span>
                                </>
                            )}
                        </div>
                    </div>
                </header>

                <div className="container-page grid py-16 lg:grid-cols-3 lg:items-start lg:gap-12">
                    <div className="space-y-6 text-lg leading-relaxed text-slate-deep lg:col-span-2">
                        {post.excerpt && (
                            <p className="text-2xl leading-snug text-foreground md:text-3xl">
                                {post.excerpt}
                            </p>
                        )}
                        <PostBody html={post.html} />
                        {post.authorProfile && (
                            <AuthorBox author={post.authorProfile} />
                        )}
                    </div>
                    <aside className="sticky top-28 hidden lg:col-span-1 lg:block">
                        <PostTags tags={post.tags} />
                        <div
                            className={
                                post.tags.length > 0 ? 'mt-8' : undefined
                            }
                        >
                            <AuthorByline post={post} initials={initials} />
                        </div>
                    </aside>
                </div>
            </article>

            {related.length > 0 && (
                <section className="border-t border-border bg-secondary/40">
                    <div className="container-page py-20">
                        <div className="flex items-end justify-between gap-6">
                            <h2>Keep reading</h2>
                            <Link
                                href={route('blog.index')}
                                className="link-underline text-sm font-medium text-ink"
                            >
                                All posts →
                            </Link>
                        </div>
                        <div className="mt-10 grid gap-8 md:grid-cols-3">
                            {related.map((item) => (
                                <Link
                                    key={item.slug}
                                    href={route('blog.show', item.slug)}
                                    className="group flex flex-col border border-brand/30 bg-card p-8 transition-colors hover:border-brand"
                                >
                                    {item.tag && (
                                        <div className="text-xs font-medium tracking-[0.14em] text-brand uppercase">
                                            {item.tag.name}
                                        </div>
                                    )}
                                    <h3 className="mt-4 text-2xl">
                                        {item.title}
                                    </h3>
                                    <p className="mt-4 text-muted-foreground">
                                        {item.excerpt}
                                    </p>
                                    <div className="mt-6 text-xs text-muted-foreground">
                                        {item.author} · {item.readingTime}
                                    </div>
                                </Link>
                            ))}
                        </div>
                    </div>
                </section>
            )}

            <PostFooter />
        </>
    );
}

function PostTags({ tags }: { tags: TagLink[] }) {
    const route = useBlogRoute();

    if (tags.length === 0) {
        return null;
    }

    return (
        <div className="flex flex-wrap gap-x-4 gap-y-1 text-xs font-medium tracking-[0.14em] text-brand uppercase">
            {tags.map((tag) => (
                <Link
                    key={tag.slug}
                    href={route('blog.tag', tag.slug)}
                    className="hover:underline"
                >
                    {tag.name}
                </Link>
            ))}
        </div>
    );
}

function AuthorByline({
    post,
    initials,
}: {
    post: PostDetail;
    initials: string;
}) {
    return (
        <div className="flex items-center gap-3 text-sm">
            {post.authorProfile?.photo ? (
                <img
                    src={post.authorProfile.photo.src}
                    srcSet={post.authorProfile.photo.srcset}
                    sizes="36px"
                    alt=""
                    className="size-9 object-cover"
                />
            ) : (
                <div className="flex size-9 items-center justify-center bg-brand-soft font-display text-lg text-brand">
                    {initials}
                </div>
            )}
            <div className="font-medium text-ink">{post.author}</div>
        </div>
    );
}

/**
 * Who wrote the Post: photo, name, job title, bio, and profile links.
 */
function AuthorBox({ author }: { author: AuthorProfile }) {
    return (
        <aside className="mt-16 flex gap-5 border-t border-border pt-10 text-base">
            {author.photo && (
                <img
                    src={author.photo.src}
                    srcSet={author.photo.srcset}
                    sizes="96px"
                    alt={author.name}
                    className="size-24 shrink-0 object-cover"
                />
            )}
            <div className="space-y-2">
                <p className="text-xs font-medium tracking-[0.14em] text-muted-foreground uppercase">
                    Written by
                </p>
                <p className="font-display text-xl text-ink">{author.name}</p>
                {author.jobTitle && (
                    <p className="text-sm text-muted-foreground">
                        {author.jobTitle}
                    </p>
                )}
                {author.bio && (
                    <p className="leading-relaxed whitespace-pre-line">
                        {author.bio}
                    </p>
                )}
                {author.links.length > 0 && (
                    <div className="flex flex-wrap gap-x-5 gap-y-1 text-sm">
                        {author.links.map((link) => (
                            <a
                                key={link.url}
                                href={link.url}
                                rel="me noopener"
                                target="_blank"
                                className="link-underline font-medium text-ink"
                            >
                                {link.label}
                            </a>
                        ))}
                    </div>
                )}
            </div>
        </aside>
    );
}
