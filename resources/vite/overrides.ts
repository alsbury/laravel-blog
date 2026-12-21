import { existsSync, realpathSync, statSync } from 'node:fs';
import path from 'node:path';
import type { Plugin } from 'vite';

const PREFIX = '@alsbury/blog/';
const EXTENSIONS = ['', '.tsx', '.ts', '/index.tsx', '/index.ts'];

/**
 * Resolves every `@alsbury/blog/...` import to the site's copy in
 * resources/js/vendor/blog when there is one, and to the package's file
 * otherwise. The package imports its own files this way, so a site can
 * replace any single page or component, however deep, by publishing it.
 */
export function blogOverrides(
    options: { packagePath?: string; overridesPath?: string } = {},
): Plugin {
    const packagePath = path.resolve(
        options.packagePath ?? 'vendor/alsbury/laravel-blog/resources/js',
    );
    const overridesPath = path.resolve(
        options.overridesPath ?? 'resources/js/vendor/blog',
    );

    return {
        name: 'alsbury-blog-overrides',
        enforce: 'pre',
        resolveId(source) {
            if (!source.startsWith(PREFIX)) {
                return null;
            }

            const file = source.slice(PREFIX.length);

            for (const base of [overridesPath, packagePath]) {
                for (const extension of EXTENSIONS) {
                    const candidate = path.join(base, file + extension);

                    if (existsSync(candidate) && statSync(candidate).isFile()) {
                        return realpathSync(candidate);
                    }
                }
            }

            return null;
        },
    };
}
