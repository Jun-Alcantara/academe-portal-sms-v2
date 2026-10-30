import type { OpenItem } from './types';

/** Items owed that share a due date or a fee item, with what is left on them together. */
export interface OwedGroup {
    key: string;
    title: string;
    /** What is left to pay on its items together, in centavos. */
    left: number;
    /** Whether any of its items is past due. */
    overdue: boolean;
    items: OpenItem[];
}

/** One group per due date, oldest first. */
export function byDueDate(items: OpenItem[]): OwedGroup[] {
    return groupBy(items, (item) => item.dueOn, (item) => `Due ${item.dueOn}`);
}

/**
 * One group per fee item, its payments under it in due order. The fee item
 * with the oldest payment still owed comes first.
 */
export function byFeeItem(items: OpenItem[]): OwedGroup[] {
    return groupBy(items, (item) => String(item.feeItemId), (item) => item.feeItem);
}

/** Groups in the order their first item comes, which keeps the oldest due first. */
function groupBy(
    items: OpenItem[],
    keyOf: (item: OpenItem) => string,
    titleOf: (item: OpenItem) => string,
): OwedGroup[] {
    const groups = new Map<string, OwedGroup>();

    for (const item of items) {
        const key = keyOf(item);
        const group = groups.get(key) ?? { key, title: titleOf(item), left: 0, overdue: false, items: [] };

        group.left += item.left;
        group.overdue ||= item.overdue;
        group.items.push(item);
        groups.set(key, group);
    }

    return [...groups.values()];
}
