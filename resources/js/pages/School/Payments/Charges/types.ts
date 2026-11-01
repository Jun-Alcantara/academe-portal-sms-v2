import type { PaymentRow } from '../types';

/**
 * One extra charge on a student: added to them alone, or their share of a
 * bulk charge. A removed one stays, for the record. Amounts in centavos;
 * dates readable already, e.g. "Oct 31, 2026".
 */
export interface ExtraChargeRow {
    id: number;
    /** "Uniform (Medium) × 2". */
    label: string;
    schoolYear: string;
    /** What is owed for it. */
    amount: number;
    /** The price before staff changed it; only when it differs from the amount. */
    original: number | null;
    /** Why the amount differs from the original. */
    reason: string | null;
    dueOn: string;
    paid: number;
    addedBy: string;
    addedOn: string;
    /** The bulk charge's label, when it came from one. */
    bulkCharge: string | null;
    removed: { by: string; on: string; reason: string } | null;
    /** Null when it is removed, its year has closed, or it is not the viewer's to remove. */
    removeUrl: string | null;
    /** The standing payments that put money on it. */
    payments: PaymentRow[];
}

/** A school year the student can be charged in: "SY 2026-2027 · Grade 5". */
export interface ChargeYear {
    /** The student's record for that year. */
    id: number;
    label: string;
}

/** A fee item that can be charged, with its sizes when it comes in sizes. */
export interface ChargeItem {
    id: number;
    name: string;
    /** In the school's order; empty when it has no sizes. Prices in centavos. */
    options: { id: number; name: string; price: number }[];
    /**
     * For an item without sizes: its price on each year record's plan, keyed
     * by the record's id. A record whose price list lacks it has no key.
     */
    listPrices: Record<string, number>;
}

/** What the add-a-charge form holds; ids as the selects give them. */
export interface ChargeDraft {
    student_year_id: string;
    fee_item_id: string;
    fee_item_option_id: string;
    quantity: string;
    amount: number | null;
    reason: string;
    due_on: string;
}

/**
 * The price the fee setup gives for what is picked, times the quantity: the
 * size's price, or the item's price on the student's plan. Null when there
 * is nothing to go on, and the amount is left for staff to type.
 */
export function suggestedAmount(items: ChargeItem[], draft: ChargeDraft): number | null {
    const item = items.find((candidate) => String(candidate.id) === draft.fee_item_id);
    const quantity = Number(draft.quantity);

    if (!item || !Number.isInteger(quantity) || quantity < 1 || quantity > 99) {
        return null;
    }

    const price =
        item.options.length > 0
            ? item.options.find((option) => String(option.id) === draft.fee_item_option_id)?.price
            : item.listPrices[draft.student_year_id];

    return price === undefined ? null : price * quantity;
}
