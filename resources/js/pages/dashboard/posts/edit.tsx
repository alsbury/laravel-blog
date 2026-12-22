import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Check, Download, ExternalLink, Link2, Trash2 } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';
import { ConfirmDialog } from '@alsbury/blog/components/blog-editor/confirm-dialog';
import { FeaturedImageField } from '@alsbury/blog/components/blog-editor/featured-image-field';
import type { FeaturedImageValue } from '@alsbury/blog/components/blog-editor/featured-image-field';
import { MarkdownBodyEditor } from '@alsbury/blog/components/blog-editor/markdown-body-editor';
import { MarkdownPreview } from '@alsbury/blog/components/blog-editor/markdown-preview';
import { PublishChecklist } from '@alsbury/blog/components/blog-editor/publish-checklist';
import type { PublishCheck } from '@alsbury/blog/components/blog-editor/publish-checklist';
import {
    nowInTimezone,
    statusFor,
} from '@alsbury/blog/components/blog-editor/publish-time';
import { RevisionsPanel } from '@alsbury/blog/components/blog-editor/revisions-panel';
import { SeoFields } from '@alsbury/blog/components/blog-editor/seo-fields';
import { SocialCardGenerator } from '@alsbury/blog/components/blog-editor/social-card-generator';
import { StatusBadge } from '@alsbury/blog/components/blog-editor/status-badge';
import { TagPicker } from '@alsbury/blog/components/blog-editor/tag-picker';
import { usePostPreview } from '@alsbury/blog/components/blog-editor/use-post-preview';
import InputError from '@alsbury/blog/components/input-error';
import { useDashboardBreadcrumbs } from '@alsbury/blog/lib/breadcrumbs';
import { useBlogRoute } from '@alsbury/blog/lib/routes';
import { useClipboard } from '@alsbury/blog/lib/use-clipboard';
import type {
    EditablePost,
    ImportedPost,
    PostRevisionDiff,
    PostRevisionSummary,
} from '@alsbury/blog/types';

type Props = {
    post: EditablePost | null;
    imported?: ImportedPost | null;
    publicUrl: string | null;
    previewLink: string | null;
    canPublish: boolean;
    canRestoreRevisions?: boolean;
    timezone: string;
    tagNames: string[];
    revisions?: PostRevisionSummary[];
    revisionDiff?: PostRevisionDiff | null;
};

type PostForm = {
    title: string;
    slug: string;
    excerpt: string;
    body: string;
    meta_description: string;
    canonical_url: string;
    published_at: string;
    tags: string[];
    featured: boolean;
    featured_image_id: number | null;
    featured_image_alt: string;
    social_image_id: number | null;
    social_image_alt: string;
};

const SEO_FIELDS = ['slug', 'excerpt', 'meta_description', 'canonical_url'];

const TABS = ['editor', 'preview', 'seo', 'revisions'] as const;

type Tab = (typeof TABS)[number];

const TAB_LABELS: Record<Tab, string> = {
    editor: 'Editor',
    preview: 'Preview',
    seo: 'SEO',
    revisions: 'Revisions',
};

export default function EditPost({
    post,
    imported,
    publicUrl,
    previewLink,
    canPublish: hasPublishPermission,
    canRestoreRevisions = false,
    timezone,
    tagNames,
    revisions,
    revisionDiff,
}: Props) {
    const { url } = usePage();
    const route = useBlogRoute();

    useDashboardBreadcrumbs('Posts', 'posts.index');
    const [copiedText, copy] = useClipboard();
    const isPreviewLinkCopied =
        previewLink !== null && copiedText === previewLink;
    const [tab, setTab] = useState<Tab>(() =>
        post !== null &&
        new URLSearchParams(url.split('?')[1] ?? '').has('revision')
            ? 'revisions'
            : 'editor',
    );
    const [generatorOpen, setGeneratorOpen] = useState(false);

    useEffect(() => {
        if (tab === 'revisions' && revisionDiff === undefined) {
            router.reload({ only: ['revisionDiff'] });
        }
        // Only on arrival from a Revision link, such as Agent Activity's.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    const isLockedForViewer =
        !hasPublishPermission && post !== null && post.status !== 'draft';
    // An imported Post Document is the whole Post, except its Featured Image.
    const form = useForm<PostForm>({
        title: imported?.title ?? post?.title ?? '',
        slug: imported?.slug ?? post?.slug ?? '',
        excerpt: imported?.excerpt ?? post?.excerpt ?? '',
        body: imported?.body ?? post?.body ?? '',
        meta_description:
            imported?.meta_description ?? post?.meta_description ?? '',
        canonical_url: imported?.canonical_url ?? post?.canonical_url ?? '',
        published_at: imported?.published_at ?? post?.published_at ?? '',
        tags: imported?.tags ?? post?.tags ?? [],
        featured: post?.featured ?? false,
        featured_image_id: post?.featured_image_id ?? null,
        featured_image_alt: post?.featured_image_alt ?? '',
        social_image_id: post?.social_image_id ?? null,
        social_image_alt: post?.social_image_alt ?? '',
    });
    // After a failed save `imported` holds what was submitted, which no longer
    // names the document's Featured Image, so remember it from the import.
    const [importedFeaturedImage] = useState(imported?.featured_image ?? '');
    const [featuredUrl, setFeaturedUrl] = useState<string | null>(
        post?.featured_image_url ?? null,
    );
    const [socialUrl, setSocialUrl] = useState<string | null>(
        post?.social_image_url ?? null,
    );
    const featured: FeaturedImageValue | null =
        form.data.featured_image_id !== null && featuredUrl
            ? {
                  id: form.data.featured_image_id,
                  url: featuredUrl,
                  alt: form.data.featured_image_alt,
              }
            : null;
    const social: FeaturedImageValue | null =
        form.data.social_image_id !== null && socialUrl
            ? {
                  id: form.data.social_image_id,
                  url: socialUrl,
                  alt: form.data.social_image_alt,
              }
            : null;

    function setFeatured(image: FeaturedImageValue | null) {
        setFeaturedUrl(image?.url ?? null);
        form.setData((data) => ({
            ...data,
            featured_image_id: image?.id ?? null,
            featured_image_alt: image?.alt ?? '',
        }));
    }

    function setSocial(image: FeaturedImageValue | null) {
        setSocialUrl(image?.url ?? null);
        form.setData((data) => ({
            ...data,
            social_image_id: image?.id ?? null,
            social_image_alt: image?.alt ?? '',
        }));
    }

    const status = statusFor(form.data.published_at || null, timezone);
    const preview = usePostPreview(form.data.body);
    const missingAlt = preview.imagesMissingAlt;
    const checks: PublishCheck[] = [
        { label: 'Title', ok: form.data.title.trim() !== '' },
        {
            label: 'Excerpt (required to publish)',
            ok: form.data.excerpt.trim() !== '',
        },
        {
            label:
                missingAlt === null
                    ? 'Checking inline images…'
                    : missingAlt === 0
                      ? 'Every inline image has alt text'
                      : `${missingAlt} inline ${missingAlt === 1 ? 'image is' : 'images are'} missing alt text`,
            ok: missingAlt === 0,
        },
        {
            label: featured
                ? 'Featured image has alt text'
                : 'No featured image (optional)',
            ok: !featured || featured.alt.trim() !== '',
        },
        {
            label: social
                ? 'Social image has alt text'
                : 'No social image (optional)',
            ok: !social || social.alt.trim() !== '',
        },
        ...(preview.imageMarkers > 0
            ? [
                  {
                      label: `${preview.imageMarkers} image ${preview.imageMarkers === 1 ? 'marker' : 'markers'} left`,
                      ok: true,
                      info: true,
                  },
              ]
            : []),
    ];
    const passesChecklist = checks.every((check) => check.ok);
    const seoHasErrors = SEO_FIELDS.some(
        (field) => form.errors[field as keyof PostForm],
    );

    function submit(publishedAt: string) {
        form.transform((data) => ({
            ...data,
            slug: data.slug || null,
            published_at: publishedAt || null,
            imported: Boolean(imported),
        }));

        const options = {
            preserveScroll: true,
            onError: (errors: Record<string, string>) => {
                if (
                    Object.keys(errors).some((field) =>
                        SEO_FIELDS.includes(field),
                    )
                ) {
                    setTab('seo');
                }
            },
        };

        if (post) {
            form.put(route('posts.update', post.id), options);
        } else {
            form.post(route('posts.store'), options);
        }
    }

    function save(event: FormEvent) {
        event.preventDefault();
        submit(form.data.published_at);
    }

    function publish() {
        const publishedAt = form.data.published_at || nowInTimezone(timezone);
        form.setData('published_at', publishedAt);
        submit(publishedAt);
    }

    return (
        <>
            <Head title={post ? `Edit: ${post.title}` : 'New Post'} />
            <form onSubmit={save} className="flex flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-center gap-3">
                    <div className="min-w-0 flex-1">
                        <input
                            value={form.data.title}
                            onChange={(event) =>
                                form.setData('title', event.target.value)
                            }
                            placeholder="Post title"
                            aria-label="Title"
                            className="w-full bg-transparent text-2xl font-semibold outline-none"
                        />
                        <InputError message={form.errors.title} />
                    </div>
                    <StatusBadge status={status} />
                    {publicUrl && (
                        <Button asChild variant="ghost" size="sm">
                            <a
                                href={publicUrl}
                                target="_blank"
                                rel="noreferrer"
                            >
                                <ExternalLink /> View
                            </a>
                        </Button>
                    )}
                    {post && (
                        <Button asChild variant="ghost" size="sm">
                            <a href={route('posts.download', post.id)} download>
                                <Download /> Download as Markdown
                            </a>
                        </Button>
                    )}
                    {previewLink && (
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            onClick={() => copy(previewLink)}
                        >
                            {isPreviewLinkCopied ? <Check /> : <Link2 />}
                            {isPreviewLinkCopied
                                ? 'Copied'
                                : 'Copy preview link'}
                        </Button>
                    )}
                    {post && (
                        <ConfirmDialog
                            trigger={
                                <Button type="button" variant="ghost" size="sm">
                                    <Trash2 /> Delete
                                </Button>
                            }
                            title="Delete this Post?"
                            description="It leaves the public site at once. You can restore it as a Draft from the Deleted tab of the Posts list."
                            confirmLabel="Delete"
                            onConfirm={() =>
                                router.delete(route('posts.destroy', post.id))
                            }
                        />
                    )}
                    <Button
                        type="submit"
                        variant="outline"
                        disabled={form.processing || isLockedForViewer}
                    >
                        {form.processing && <Spinner />} Save
                    </Button>
                </div>

                {imported && (
                    <p className="rounded-md border bg-muted/50 px-3 py-2 text-sm text-muted-foreground">
                        Filled from an imported document. Nothing is saved until
                        you click Save.
                        {importedFeaturedImage !== '' &&
                            ' The document names a Featured Image, which is never imported: add it below.'}
                    </p>
                )}

                <div className="grid flex-1 gap-4 lg:grid-cols-[minmax(0,1fr)_20rem]">
                    <div className="flex min-w-0 flex-col gap-3">
                        <div
                            className="flex items-center gap-1 border-b"
                            role="tablist"
                        >
                            {TABS.filter(
                                (key) => key !== 'revisions' || post !== null,
                            ).map((key) => (
                                <button
                                    key={key}
                                    type="button"
                                    role="tab"
                                    aria-selected={tab === key}
                                    onClick={() => setTab(key)}
                                    className={cn(
                                        '-mb-px border-b-2 px-3 py-2 text-sm font-medium',
                                        tab === key
                                            ? 'border-foreground'
                                            : 'border-transparent text-muted-foreground',
                                    )}
                                >
                                    {TAB_LABELS[key]}
                                    {key === 'seo' && seoHasErrors && (
                                        <span className="ml-1 text-destructive">
                                            •
                                        </span>
                                    )}
                                </button>
                            ))}
                        </div>

                        {tab === 'editor' && (
                            <div className="flex min-h-0 flex-1 flex-col gap-2">
                                <MarkdownBodyEditor
                                    value={form.data.body}
                                    onChange={(body) =>
                                        form.setData('body', body)
                                    }
                                />
                                <InputError message={form.errors.body} />
                            </div>
                        )}
                        {tab === 'preview' && (
                            <MarkdownPreview
                                html={preview.html}
                                processing={preview.processing}
                            />
                        )}
                        {tab === 'revisions' && post && (
                            <RevisionsPanel
                                postId={post.id}
                                postSlug={post.slug}
                                isScheduledOrPublished={post.status !== 'draft'}
                                canRestore={canRestoreRevisions}
                                revisions={revisions}
                                diff={revisionDiff}
                                timezone={timezone}
                            />
                        )}
                        {tab === 'seo' && (
                            <SeoFields
                                values={{
                                    slug: form.data.slug,
                                    excerpt: form.data.excerpt,
                                    meta_description:
                                        form.data.meta_description,
                                    canonical_url: form.data.canonical_url,
                                }}
                                errors={form.errors}
                                publicUrlPlaceholder={
                                    publicUrl ?? 'This Post’s own URL'
                                }
                                onChange={(field, value) =>
                                    form.setData(field, value)
                                }
                            />
                        )}
                    </div>

                    <aside className="flex flex-col gap-4">
                        <Card>
                            <CardHeader>
                                <CardTitle className="text-sm">
                                    Publishing
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="grid gap-3">
                                {!hasPublishPermission && (
                                    <p className="text-sm text-muted-foreground">
                                        {isLockedForViewer
                                            ? 'This Post is Scheduled or Published. Only Staff who may publish can change it.'
                                            : 'You can save Drafts. Someone who may publish will set the date.'}
                                    </p>
                                )}
                                <Input
                                    type="datetime-local"
                                    aria-label="Publish date"
                                    disabled={!hasPublishPermission}
                                    value={form.data.published_at}
                                    onChange={(event) =>
                                        form.setData(
                                            'published_at',
                                            event.target.value,
                                        )
                                    }
                                />
                                <InputError
                                    message={form.errors.published_at}
                                />
                                <div className="flex gap-2">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        disabled={!hasPublishPermission}
                                        onClick={() =>
                                            form.setData(
                                                'published_at',
                                                nowInTimezone(timezone),
                                            )
                                        }
                                    >
                                        Now
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        disabled={
                                            !hasPublishPermission ||
                                            form.data.published_at === ''
                                        }
                                        onClick={() =>
                                            form.setData('published_at', '')
                                        }
                                    >
                                        Unpublish
                                    </Button>
                                </div>
                                <p className="text-xs text-muted-foreground">
                                    No date is a Draft. A future date schedules
                                    the Post. Times are {timezone}.
                                </p>
                                <PublishChecklist checks={checks} />
                                <Button
                                    type="button"
                                    disabled={
                                        !hasPublishPermission ||
                                        !passesChecklist ||
                                        form.processing
                                    }
                                    onClick={publish}
                                >
                                    {status === 'draft'
                                        ? 'Publish'
                                        : 'Save and publish'}
                                </Button>
                            </CardContent>
                        </Card>
                        <Card>
                            <CardHeader>
                                <CardTitle className="text-sm">Tags</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <TagPicker
                                    value={form.data.tags}
                                    existing={tagNames}
                                    onChange={(tags) =>
                                        form.setData('tags', tags)
                                    }
                                />
                                <InputError
                                    message={
                                        form.errors.tags ??
                                        Object.entries(form.errors).find(
                                            ([field]) =>
                                                field.startsWith('tags.'),
                                        )?.[1]
                                    }
                                />
                            </CardContent>
                        </Card>
                        <Card>
                            <CardHeader>
                                <CardTitle className="text-sm">
                                    Featured
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                <label className="flex items-center gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        checked={form.data.featured}
                                        onChange={(event) =>
                                            form.setData(
                                                'featured',
                                                event.target.checked,
                                            )
                                        }
                                    />
                                    Feature this Post
                                </label>
                                <InputError message={form.errors.featured} />
                            </CardContent>
                        </Card>
                        <Card>
                            <CardHeader>
                                <CardTitle className="text-sm">
                                    Featured image
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                <FeaturedImageField
                                    value={featured}
                                    error={
                                        form.errors.featured_image_id ??
                                        form.errors.featured_image_alt
                                    }
                                    onChange={setFeatured}
                                    onGenerate={() => setGeneratorOpen(true)}
                                />
                            </CardContent>
                        </Card>
                        <Card>
                            <CardHeader>
                                <CardTitle className="text-sm">
                                    Social image
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                <FeaturedImageField
                                    value={social}
                                    purpose="social"
                                    addLabel="Add social image"
                                    addHint="Optional. At least 1200 px wide. Overrides the featured image on social cards."
                                    dialogTitle="Social image"
                                    error={
                                        form.errors.social_image_id ??
                                        form.errors.social_image_alt
                                    }
                                    onChange={setSocial}
                                />
                            </CardContent>
                        </Card>
                    </aside>
                </div>
            </form>
            {generatorOpen && (
                <SocialCardGenerator
                    open={generatorOpen}
                    initialTitle={form.data.title}
                    featuredUrl={featuredUrl}
                    onClose={() => setGeneratorOpen(false)}
                    onApplied={(image, alt) => {
                        setSocial({
                            id: image.id,
                            url: image.url,
                            alt,
                        });
                        setGeneratorOpen(false);
                    }}
                />
            )}
        </>
    );
}
