import type { PermissionGroup } from '@/components/ui';

export type DiscountKind = 'percentage' | 'fixed';

/** One discount as the server sends it. */
export interface DiscountProp {
    id: number;
    name: string;
    kind: DiscountKind;
    /** Basis points for a percentage (5000 is 50%), centavos for a fixed sum. */
    amount: number;
    feeItemIds: string[];
}

/**
 * One discount on the screen. `key` is what React and the list hold on to,
 * because a discount added a moment ago has no id yet.
 */
export interface DiscountRow {
    key: string;
    id: number | null;
    name: string;
    kind: DiscountKind;
    /** Null while the amount box is empty. */
    amount: number | null;
    feeItemIds: string[];
}

/** The fee items a discount can come off, grouped as on the fee items screen. */
export type FeeItemGroup = PermissionGroup;

export function asRow(discount: DiscountProp): DiscountRow {
    return { ...discount, key: `saved-${discount.id}` };
}

/** What the Save button sends: the whole list, in the order it applies. */
export function asPayload(rows: DiscountRow[]) {
    return {
        discounts: rows.map((row) => ({
            id: row.id,
            name: row.name,
            kind: row.kind,
            amount: row.amount ?? 0,
            fee_item_ids: row.feeItemIds.map(Number),
        })),
    };
}

/**
 * Whether anything differs from what was last saved, order included.
 * Compared as what would be sent, so a box ticked and unticked again is
 * not a change.
 */
export function differs(rows: DiscountRow[], saved: DiscountProp[]): boolean {
    return JSON.stringify(asPayload(rows)) !== JSON.stringify(asPayload(saved.map(asRow)));
}
