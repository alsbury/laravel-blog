export type TagLink = {
    name: string;
    slug: string;
};

export type PostExcerpt = {
    slug: string;
    title: string;
    excerpt: string | null;
    author: string;
    publishedOn: string | null;
    readingTime: string;
    tag: TagLink | null;
    featured: boolean;
    featuredImage: {
        url: string;
        srcset: string;
        sizes: string;
        alt: string | null;
    } | null;
};

export type AuthorProfile = {
    name: string;
    jobTitle: string | null;
    bio: string | null;
    photo: { src: string; srcset: string } | null;
    links: { label: string; url: string }[];
};

export type PostDetail = PostExcerpt & {
    lastUpdatedOn: string | null;
    metaDescription: string | null;
    tags: TagLink[];
    html: string;
    authorProfile: AuthorProfile | null;
};

/**
 * The Author profile form's values on the profile settings page.
 */
export type AuthorProfileValues = {
    display_name: string | null;
    job_title: string | null;
    bio: string | null;
    photo_url: string | null;
    linkedin_url: string | null;
    website_url: string | null;
    github_url: string | null;
};

/**
 * The Author profile form's props, from Blog::authorProfileForm().
 */
export type AuthorProfileForm = {
    values: AuthorProfileValues;
    urls: { update: string; removePhoto: string };
};

export type Paginated<T> = {
    data: T[];
    links: {
        first: string | null;
        last: string | null;
        prev: string | null;
        next: string | null;
    };
    meta: {
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
};

export type PostStatusValue = 'draft' | 'scheduled' | 'published';

export type DashboardPostRow = {
    id: number;
    title: string;
    slug: string;
    status: PostStatusValue;
    publishedOn: string | null;
    lastUpdatedOn: string | null;
    isDeleted: boolean;
    tags: string[];
};

export type EditablePost = {
    id: number;
    title: string;
    slug: string;
    excerpt: string | null;
    body: string;
    meta_description: string | null;
    canonical_url: string | null;
    featured: boolean;
    featured_image_id: number | null;
    featured_image_alt: string | null;
    featured_image_url: string | null;
    social_image_id: number | null;
    social_image_alt: string | null;
    social_image_url: string | null;
    published_at: string | null;
    status: PostStatusValue;
    tags: string[];
};

export type ImportedPost = {
    title: string;
    slug: string;
    excerpt: string;
    body: string;
    meta_description: string;
    canonical_url: string;
    published_at: string;
    tags: string[];
    featured_image: string;
};

export type ImportMatch = {
    id: number;
    title: string;
    slug: string;
    status: PostStatusValue;
    isDeleted: boolean;
};

/**
 * What an import does when its Slug belongs to a Post (App\Enums\OnExistingPost).
 */
export type OnExistingPost = 'update' | 'new';

export type DashboardTagRow = {
    id: number;
    name: string;
    slug: string;
    postsCount: number;
    isDeleted: boolean;
};

export type PostSeo = {
    canonical: string;
    description: string | null;
    robots: string;
    openGraph: {
        type: string;
        title: string;
        description: string | null;
        url: string;
        siteName: string;
        locale: string;
        publishedTime: string | null;
        modifiedTime: string | null;
        tags: string[];
        image: {
            url: string;
            width: number;
            height: number;
            alt: string | null;
            type: string;
        } | null;
    };
    twitter: { card: string; site?: string };
    jsonLd: string;
};

export type RevisionSourceValue = 'edited' | 'imported' | 'restored';

export type PostRevisionSummary = {
    id: number;
    created_at: string | null;
    author: string;
    agent: string | null;
    source: RevisionSourceValue;
    restored_from_revision_id: number | null;
    changed: string[];
};

export type PostRevisionDiff = {
    revision_id: number;
    compare: 'previous' | 'current';
    fields: { field: string; diff: string }[];
};

export type PostRevisionPreview = {
    id: number;
    savedAt: string | null;
    isScheduledOrPublished: boolean;
    canRestore: boolean;
    postId: number;
};
