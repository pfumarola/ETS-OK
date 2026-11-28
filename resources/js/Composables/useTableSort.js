import { router } from '@inertiajs/vue3';

/**
 * Server-side table sorting via query string (sort + direction).
 *
 * @param {string} routeName Ziggy route name for the Index page
 * @param {() => Record<string, any>} getFilters Current filters (including sort/direction)
 */
export function useTableSort(routeName, getFilters) {
    function sortBy(field) {
        const current = getFilters?.() ?? {};
        const currentSort = current.sort ?? '';
        const currentDirection = current.direction === 'desc' ? 'desc' : 'asc';

        let direction = 'asc';
        if (currentSort === field) {
            direction = currentDirection === 'asc' ? 'desc' : 'asc';
        }

        // Aggiorna lo stato locale (form reactive) così con preserveState l'UI resta allineata
        if (current && typeof current === 'object') {
            current.sort = field;
            current.direction = direction;
        }

        router.get(
            route(routeName),
            { ...current, sort: field, direction },
            { preserveState: true, preserveScroll: true },
        );
    }

    return { sortBy };
}
