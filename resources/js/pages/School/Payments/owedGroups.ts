import type { OpenItem } from './types';

/** The items owed on one fee item, with what is left on them together. */
export interface FeeItemGroup {
    key: string;
    title: string;
    /** What is left to pay on its items together, in centavos. */
    left: number;
    items: OpenItem[];
}

/**
 * One group per fee item, its payments under it in plan order. Groups come
 * in the order their first item does, so the fee item paid first leads.
 */
export function byFeeItem(items: OpenItem[]): FeeItemGroup[] {
    const groups = new Map<number, FeeItemGroup>();

    for (const item of items) {
        const group = groups.get(item.feeItemId) ?? {
            key: String(item.feeItemId),
            title: item.feeItem,
            left: 0,
            items: [],
        };

        group.left += item.left;
        group.items.push(item);
        groups.set(item.feeItemId, group);
    }

    return [...groups.values()];
}
