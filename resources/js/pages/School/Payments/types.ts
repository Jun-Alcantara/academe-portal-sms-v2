/** One installment of one fee item still owed: what a payment can go to. */
export interface OpenItem {
    id: number;
    /** "Tuition · Q1", with "(2025-2026)" after it when it is from an earlier year. */
    label: string;
    /** Which payment of the plan it is part of: matches a PlanTerm's key. */
    termKey: string;
    /** The student's charge it belongs to: one per fee item per school year. */
    feeItemId: number;
    /** "Tuition", with "(2025-2026)" after it when it is from an earlier year. */
    feeItem: string;
    /** Which payment of the fee item it is: "Q1", "Due at enrollment". */
    part: string;
    dueOn: string;
    overdue: boolean;
    /** What is left to pay on it, in centavos. */
    left: number;
}

/**
 * One payment of a student's plan, with every fee item's share of it added
 * together. The fees due at enrollment are one too, ahead of the plan's own.
 * Amounts in centavos.
 */
export interface PlanTerm {
    key: string;
    /** "1st Payment", or "Due at enrollment". */
    name: string;
    atEnrollment: boolean;
    dueOn: string;
    amount: number;
    paid: number;
    overdue: boolean;
}

/** One school year's payment plan: "Quarterly · SY 2026-2027" and its payments in order. */
export interface PlanYear {
    key: string;
    title: string;
    terms: PlanTerm[];
}

/** How money reached the school. Cash is the one that asks for no reference. */
export interface PaymentCategoryOption {
    id: number;
    name: string;
    isCash: boolean;
}

/** One item a payment is going to, as the cashier sets it up. */
export interface LineDraft {
    id: number;
    ticked: boolean;
    amount: number;
}

/** A recorded payment, the same wherever it is shown. Amounts in centavos. */
export interface PaymentRow {
    id: number;
    orNumber: string;
    category: string;
    reference: string | null;
    amount: number;
    paidOn: string;
    student: string;
    studentNumber: string | null;
    recordedBy: string;
    lines: { id: number; label: string; amount: number }[];
    voided: { by: string; on: string; reason: string } | null;
    /** Only for someone who may void it, and only while it stands. */
    voidUrl: string | null;
}

/**
 * The total received, laid over what is owed in plan order: each item takes
 * what is left on it until the money runs out. Only the payments the
 * cashier ticked take any, or every one from the top when none is ticked.
 * A suggestion only; the cashier can change it, and the server checks
 * whatever is sent.
 */
export function fillInOrder(items: OpenItem[], total: number, chosenTerms: string[]): LineDraft[] {
    let rest = Math.max(total, 0);

    return items.map((item) => {
        const takes = chosenTerms.length === 0 || chosenTerms.includes(item.termKey);
        const amount = takes ? Math.min(item.left, rest) : 0;
        rest -= amount;

        return { id: item.id, ticked: amount > 0, amount };
    });
}
