import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import type { AdminListData } from '../../admin/admin-list-data';

type ListColumn = AdminListData['columns'][number];
type Direction = 'asc' | 'desc';
type Sort = { key: string; direction: Direction };

/** Every shape the list query names its ordering with: scalar `orderBy` and `orderBy[]`, `orderBy[0]` or any other bracket key. */
const ORDER_PARAMETER = /^order(By|Type)(\[[^\]]*\])?$/;

/**
 * The sort links of the admin list header, built from the ordering the server resolved
 * (`sortDirection`/`sortRank`), never re-parsed from the URL.
 *
 * - Single: a plain click on desktop. The only sorted column cycles asc → desc → default,
 *   an unsorted one starts at asc, one among several becomes the only sort with its direction flipped.
 * - Added: Shift+click on desktop and a tap on mobile. An unsorted column is appended at asc,
 *   a sorted one flips asc → desc in place, then drops out.
 */
export function useAdminListSort(columns: () => ListColumn[], pageUrl: () => string) {
    const { t } = useI18n();
    const activeSorts = computed<Sort[]>(() => columns()
        .filter((column): column is ListColumn & { sortDirection: Direction; sortRank: number } => column.sortDirection !== null && column.sortRank !== null)
        .sort((first, second) => first.sortRank - second.sortRank)
        .map(column => ({ key: column.key, direction: column.sortDirection })));
    /** The priority badge only means something once a second column joins the sort. */
    const showsRank = computed(() => activeSorts.value.length > 1);

    const nextDirection = (direction: Direction | null): Direction | null => (direction === null ? 'asc' : direction === 'asc' ? 'desc' : null);

    function singleSorts(column: ListColumn): Sort[] {
        if (column.sortDirection !== null && activeSorts.value.length > 1) {
            return [{ key: column.key, direction: column.sortDirection === 'asc' ? 'desc' : 'asc' }];
        }
        const direction = nextDirection(column.sortDirection);
        return direction ? [{ key: column.key, direction }] : [];
    }
    function addedSorts(column: ListColumn): Sort[] {
        const direction = nextDirection(column.sortDirection);
        if (column.sortDirection === null) {
            return [...activeSorts.value, { key: column.key, direction: 'asc' }];
        }
        return direction
            ? activeSorts.value.map(sort => (sort.key === column.key ? { ...sort, direction } : sort))
            : activeSorts.value.filter(sort => sort.key !== column.key);
    }
    /** One sort keeps the scalar form of Part A bookmarks; several use parallel lists in priority order; none leaves the configured default. */
    function sortUrl(sorts: Sort[]): string {
        const url = new URL(pageUrl());
        [...url.searchParams.keys()].filter(key => ORDER_PARAMETER.test(key)).forEach(key => url.searchParams.delete(key));
        if (sorts.length === 1) {
            url.searchParams.set('orderBy', sorts[0].key);
            url.searchParams.set('orderType', sorts[0].direction);
        } else {
            sorts.forEach(({ key, direction }) => {
                url.searchParams.append('orderBy[]', key);
                url.searchParams.append('orderType[]', direction);
            });
        }
        return url.href;
    }
    /** Describes the state the link leads to for this column. */
    function sortLabel(column: ListColumn, sorts: Sort[]): string {
        const direction = sorts.find(sort => sort.key === column.key)?.direction;
        if (direction) {
            return t(`admin.list.sort_${direction === 'asc' ? 'ascending' : 'descending'}`, { column: column.label });
        }
        return t(sorts.length ? 'admin.list.sort_remove' : 'admin.list.sort_clear', { column: column.label });
    }

    return {
        showsRank,
        singleSortUrl: (column: ListColumn): string => sortUrl(singleSorts(column)),
        addedSortUrl: (column: ListColumn): string => sortUrl(addedSorts(column)),
        singleSortLabel: (column: ListColumn): string => sortLabel(column, singleSorts(column)),
        addedSortLabel: (column: ListColumn): string => sortLabel(column, addedSorts(column)),
        sortIcon: (column: ListColumn): string => (column.sortDirection ? `fa-solid fa-arrow-${column.sortDirection === 'asc' ? 'up' : 'down'}` : ''),
    };
}
