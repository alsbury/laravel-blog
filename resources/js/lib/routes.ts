import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';

/**
 * The Blog's routes, by their name inside the package, mapped to their URI
 * on this site, for example `{ 'posts.edit': 'admin/posts/{post}/edit' }`.
 * The server shares them on every Blog page, so the package never depends
 * on where a site mounts the Blog or on the site's generated route helpers.
 */
export type BlogRoutes = Record<string, string>;

export type RouteParameters = string | number | Record<string, string | number>;

export type QueryParameters = Record<
    string,
    string | number | boolean | null | undefined
>;

/**
 * Builds a URL from a URI template such as `admin/posts/{post}/edit`. A
 * single value fills the first parameter; an object fills them by name.
 * Query values that are null, undefined or false are left out.
 */
export function buildUrl(
    template: string,
    parameters?: RouteParameters,
    query?: QueryParameters,
): string {
    let first = true;

    const path = template.replace(
        /\{([^}:?]+)(?::[^}?]+)?\??\}/g,
        (_match, name: string) => {
            let value: string | number | undefined;

            if (parameters !== undefined && typeof parameters === 'object') {
                value = parameters[name];
            } else if (first) {
                value = parameters;
            }

            first = false;

            return value === undefined ? '' : encodeURIComponent(String(value));
        },
    );

    const search = new URLSearchParams();

    for (const [key, value] of Object.entries(query ?? {})) {
        if (value !== null && value !== undefined && value !== false) {
            search.append(key, value === true ? '1' : String(value));
        }
    }

    const url = '/' + path.replace(/^\/+/, '').replace(/\/+$/, '');
    const queryString = search.toString();

    return queryString === '' ? url : `${url}?${queryString}`;
}

/**
 * The routes from the last Blog page, for parts of the editor that React
 * renders outside the Inertia app, such as Milkdown's node views.
 */
let latestRoutes: BlogRoutes | undefined;

function usePageRoutes(): BlogRoutes | undefined {
    try {
        return usePage<{ blogRoutes?: BlogRoutes }>().props.blogRoutes;
    } catch {
        return undefined;
    }
}

/**
 * Returns a function that builds a URL for one of the Blog's routes. It
 * also works outside the Inertia app, using the routes of the page that
 * rendered last.
 */
export function useBlogRoute(): (
    name: string,
    parameters?: RouteParameters,
    query?: QueryParameters,
) => string {
    const pageRoutes = usePageRoutes();

    useEffect(() => {
        if (pageRoutes !== undefined) {
            latestRoutes = pageRoutes;
        }
    }, [pageRoutes]);

    return (name, parameters, query) => {
        const template = (pageRoutes ?? latestRoutes)?.[name];

        if (template === undefined) {
            throw new Error(`The Blog has no route named [${name}].`);
        }

        return buildUrl(template, parameters, query);
    };
}
