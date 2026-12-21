/**
 * Page modules as `import.meta.glob()` returns them, lazily loaded.
 */
export type PageModules<T> = Record<string, () => Promise<T>>;

/**
 * Finds the module for a `blog::` page, such as `blog::site/show`: a copy
 * the site published to resources/js/vendor/blog/pages first, then the
 * package's own. Returns undefined for a name without the `blog::` prefix
 * or a page that doesn't exist.
 */
export function findBlogPage<T>(
    name: string,
    packagePages: PageModules<T>,
    sitePages: PageModules<T> = {},
): (() => Promise<T>) | undefined {
    if (!name.startsWith('blog::')) {
        return undefined;
    }

    const suffix = `/pages/${name.slice('blog::'.length)}.tsx`;

    for (const pages of [sitePages, packagePages]) {
        const key = Object.keys(pages).find((path) => path.endsWith(suffix));

        if (key !== undefined) {
            return pages[key];
        }
    }

    return undefined;
}
