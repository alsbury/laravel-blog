import { setLayoutProps } from '@inertiajs/react';
import { useBlogRoute } from '@alsbury/blog/lib/routes';

/**
 * Sets the dashboard layout's breadcrumbs, after the site's dashboard home
 * when the site names one in `blog.routes.dashboard_home`.
 */
export function useDashboardBreadcrumbs(
    title: string,
    routeName: string,
): void {
    const route = useBlogRoute();
    let home: { title: string; href: string }[] = [];

    try {
        home = [{ title: 'Dashboard', href: route('dashboard.home') }];
    } catch {
        home = [];
    }

    setLayoutProps({
        breadcrumbs: [...home, { title, href: route(routeName) }],
    });
}
