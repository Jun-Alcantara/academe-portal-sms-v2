import type { Grouping } from './FeeItemList';
import type { CategoryRow, FeeItemRow } from './types';

/**
 * The list as it is drawn: one heading per group the school set up, in the
 * school's order, then everything ungrouped.
 *
 * A group with nothing in it is left out — while a search is running that
 * is most of them, and a column of empty headings is not a search result.
 * Ungrouped items come last because that is where unfinished work belongs,
 * not in front of the things the school has already sorted out.
 *
 * The groups are in the school's own order; the items inside each one come
 * already A to Z from the server, and newly added ones are slotted in so
 * they do not sit at the bottom until the page is reloaded.
 */
export function groupRows(rows: FeeItemRow[], categories: CategoryRow[]): Grouping[] {
    const headings: { key: string; title: string; categoryId: number | null }[] = [
        ...categories.map((category) => ({
            key: `group-${category.id}`,
            title: category.name,
            categoryId: category.id,
        })),
        { key: 'ungrouped', title: 'Not grouped', categoryId: null },
    ];

    return headings
        .map((heading) => ({
            ...heading,
            rows: rows
                .filter((row) => row.categoryId === heading.categoryId)
                .sort(byName),
        }))
        .filter((group) => group.rows.length > 0);
}

/**
 * A to Z, the way a person reads a list rather than the way a computer
 * sorts one — so "ID card" and "Identification" land where they are
 * looked for, and an item with no name yet goes to the end.
 */
function byName(a: FeeItemRow, b: FeeItemRow): number {
    if (a.name.trim() === '') {
        return 1;
    }

    if (b.name.trim() === '') {
        return -1;
    }

    return a.name.localeCompare(b.name, undefined, { numeric: true, sensitivity: 'base' });
}

