/** One installment of one fee item still owed: what a payment can go to. */
export interface OpenItem {
    id: number;
    /** "Tuition · Q1", with "(2025-2026)" after it when it is from an earlier year. */
    label: string;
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
    /** "1st Payment", "Due at enrollment", or "Extra charges". */
    name: string;
    atEnrollment: boolean;
    dueOn: string;
    amount: number;
    paid: number;
    overdue: boolean;
    /**
     * Every fee item in it, paid ones included, in order. The id is the
     * installment's, the same as an OpenItem's; feeItemId is the student's
     * charge, one per fee item per school year. Amounts in centavos. Only an
     * extra charge has a due date of its own; the rest are due with the term.
     * Overdue is the item's own: still owing and past its date.
     */
    items: {
        id: number;
        feeItemId: number;
        feeItem: string;
        amount: number;
        paid: number;
        dueOn: string | null;
        overdue: boolean;
    }[];
}

/** One school year's payment plan: "Quarterly · SY 2026-2027" and its payments in order. */
export interface PlanYear {
    key: string;
    title: string;
    terms: PlanTerm[];
}

/**
 * One choice under Paid by: Cash, or one of the school's payment methods.
 * Cash is the one that asks for no reference.
 */
export interface PaidByOption {
    /** "cash", or the payment method's id. */
    value: string;
    /** "GCash (E-Wallet)": the method and the category it is counted under. */
    label: string;
    /** "GCash", as the payment will read. */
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
    /** "Cash", or the payment method it came through. */
    paidBy: string;
    reference: string | null;
    amount: number;
    paidOn: string;
    student: string;
    studentNumber: string | null;
    recordedBy: string;
    /** When it was entered, e.g. "October 30, 2026 at 4:40 PM". */
    recordedAt: string;
    lines: { id: number; label: string; amount: number }[];
    voided: { by: string; on: string; reason: string } | null;
    /** Only for someone who may void it, and only while it stands. */
    voidUrl: string | null;
}

/**
 * The total received, laid over what is owed in plan order: each item takes
 * what is left on it until the money runs out, enrollment fees first. A
 * suggestion only; the cashier can change it, and the server checks
 * whatever is sent.
 */
export function fillInOrder(items: OpenItem[], total: number): LineDraft[] {
    let rest = Math.max(total, 0);

    return items.map((item) => {
        const amount = Math.min(item.left, rest);
        rest -= amount;

        return { id: item.id, ticked: amount > 0, amount };
    });
}
