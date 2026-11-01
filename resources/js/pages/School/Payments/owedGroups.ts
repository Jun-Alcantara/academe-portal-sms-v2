import type { PlanYear } from './types';

/** One fee item's share of one payment of the plan, paid or not. Amounts in centavos. */
export interface OwedPart {
    id: number;
    /** The fee item under a term, the term under a fee item. */
    label: string;
    /** Under a fee item, when this part is due; under a term, the term says. */
    dueOn: string | null;
    amount: number;
    paid: number;
}

/**
 * A heading in either view, with everything under it: a payment of the
 * plan in the Terms view, a fee item in the Fee item view. Amounts in
 * centavos.
 */
export interface OwedGroup {
    key: string;
    name: string;
    dueOn: string | null;
    amount: number;
    paid: number;
    overdue: boolean;
    parts: OwedPart[];
}

/** Each payment of one year's plan, its fee items under it. */
export function termGroups(plan: PlanYear): OwedGroup[] {
    return plan.terms.map((term) => ({
        key: term.key,
        name: term.name,
        dueOn: term.dueOn,
        amount: term.amount,
        paid: term.paid,
        overdue: term.overdue,
        // Only an extra charge brings a date of its own; anything else is due with the term.
        parts: term.items.map((item) => ({ ...item, label: item.feeItem, dueOn: item.dueOn })),
    }));
}

/**
 * The same parts turned the other way: one group per fee item, its payments
 * under it in plan order. Fee items come in the order they first appear, so
 * those due at enrollment lead.
 */
export function feeItemGroups(plans: PlanYear[]): OwedGroup[] {
    const groups = new Map<number, OwedGroup>();

    for (const term of plans.flatMap((plan) => plan.terms)) {
        for (const item of term.items) {
            const group = groups.get(item.feeItemId) ?? {
                key: String(item.feeItemId),
                name: item.feeItem,
                dueOn: null,
                amount: 0,
                paid: 0,
                overdue: false,
                parts: [],
            };

            group.amount += item.amount;
            group.paid += item.paid;
            // Each item is late by its own date: one extra charge overdue says nothing of the next.
            group.overdue ||= item.overdue;
            group.parts.push({ ...item, label: term.name, dueOn: item.dueOn ?? term.dueOn });
            groups.set(item.feeItemId, group);
        }
    }

    return [...groups.values()];
}

/** Whether a group has nothing left to pay. */
export function isPaid(group: OwedGroup): boolean {
    return group.paid >= group.amount;
}
