import { newRow, toRows, type Row } from '../rows';

/**
 * The page Inertia hands back after a save or a removal. Only its props
 * are read — the fresh list, to replace what the screen is holding.
 */
export interface PageAnswer {
    props: Record<string, unknown>;
}

/** What relies on a fee item or a plan, ready to be read out. */
export interface Dependant {
    label: string;
    count: number;
}

/** One priced choice within a fee item. The price is in whole centavos. */
export interface OptionRow extends Row {
    priceCentavos: number;
}

export interface FeeItemRow extends Row {
    /** The group it sits under, or null for one the school has not grouped. */
    categoryId: number | null;
    paidUponEnrollment: boolean;
    options: OptionRow[];
    dependants: Dependant[];
    /** Null until it has been saved once — there is nothing to remove yet. */
    removeUrl: string | null;
}

/** A fee item as the server sends it. */
export interface FeeItemProp {
    id: number;
    name: string;
    categoryId: number | null;
    paidUponEnrollment: boolean;
    options: { id: number; name: string; priceCentavos: number }[];
    dependants: Dependant[];
    removeUrl: string;
}

/** A group as the server sends it, with how many items it holds. */
export interface CategoryProp {
    id: number;
    name: string;
    itemCount: number;
}

export interface CategoryRow extends Row {
    itemCount: number;
}

export function toFeeItemRows(items: FeeItemProp[]): FeeItemRow[] {
    return items.map((item) => ({
        ...toRows([item])[0],
        categoryId: item.categoryId,
        paidUponEnrollment: item.paidUponEnrollment,
        options: item.options.map((option) => ({
            ...toRows([option])[0],
            priceCentavos: option.priceCentavos,
        })),
        dependants: item.dependants,
        removeUrl: item.removeUrl,
    }));
}

export function toCategoryRows(categories: CategoryProp[]): CategoryRow[] {
    return categories.map((category) => ({
        ...toRows([category])[0],
        itemCount: category.itemCount,
    }));
}

export function newFeeItemRow(categoryId: number | null): FeeItemRow {
    return {
        ...newRow(),
        categoryId,
        paidUponEnrollment: false,
        options: [],
        dependants: [],
        removeUrl: null,
    };
}

export function newOptionRow(): OptionRow {
    return { ...newRow(), priceCentavos: 0 };
}

/**
 * The shape the server takes back — the changed items only, never the whole
 * list. Prices stay centavos the whole way.
 */
export function toFeeItemsPayload(rows: FeeItemRow[]) {
    return rows.map((row) => ({
        id: row.id,
        name: row.name,
        fee_category_id: row.categoryId,
        paid_upon_enrollment: row.paidUponEnrollment,
        options: row.options.map((option) => ({
            id: option.id,
            name: option.name,
            price_centavos: option.priceCentavos,
        })),
    }));
}

/**
 * How the Save button reads: what it is about to do, counted out, so
 * nothing is ever written without having been offered first.
 */
export function describeChanges(added: number, updated: number): string {
    const parts: string[] = [];

    if (added > 0) {
        parts.push(`${added} new`);
    }

    if (updated > 0) {
        parts.push(`${updated} ${updated === 1 ? 'change' : 'changes'}`);
    }

    return parts.length === 0 ? 'Save' : `Save ${parts.join(', ')}`;
}

/**
 * Whether a fee item answers what was typed into the search box.
 *
 * Matches the name, the group it sits under, and its options' names — a
 * school looking for "medium" is looking for the uniform that comes in one,
 * and a school typing a group name wants everything under it.
 */
export function matchesSearch(
    row: FeeItemRow,
    query: string,
    categoryName: (id: number | null) => string,
): boolean {
    const needle = query.trim().toLowerCase();

    if (needle === '') {
        return true;
    }

    const haystack = [row.name, categoryName(row.categoryId), ...row.options.map((o) => o.name)]
        .join(' ')
        .toLowerCase();

    return haystack.includes(needle);
}

// ------------------------------------------------------------- payment plans

/** One payment of a plan. A name and a place in the sequence, nothing else. */
export type PaymentRow = Row;

export interface PaymentPlanRow extends Row {
    payments: PaymentRow[];
    dependants: Dependant[];
    /** Null until it has been saved once — there is nothing to remove yet. */
    removeUrl: string | null;
}

/** A payment plan as the server sends it. */
export interface PaymentPlanProp {
    id: number;
    name: string;
    payments: { id: number; name: string }[];
    dependants: Dependant[];
    removeUrl: string;
}

export function toPaymentPlanRows(plans: PaymentPlanProp[]): PaymentPlanRow[] {
    return plans.map((plan) => ({
        ...toRows([plan])[0],
        payments: toRows(plan.payments),
        dependants: plan.dependants,
        removeUrl: plan.removeUrl,
    }));
}

export function newPaymentPlanRow(): PaymentPlanRow {
    return { ...newRow(), payments: [newRow()], dependants: [], removeUrl: null };
}

/**
 * The shape the server takes back — the changed plans only. Names and
 * order; due dates belong to a school year and are written elsewhere.
 */
export function toPaymentPlansPayload(rows: PaymentPlanRow[]) {
    return rows.map((row) => ({
        id: row.id,
        name: row.name,
        payments: row.payments.map((payment) => ({ id: payment.id, name: payment.name })),
    }));
}

// ----------------------------------------------------------------- due dates

/** One payment with the day it falls due in the year being shown. */
export interface DueDateRow extends Row {
    /** Null until somebody fills it in — which is what unfinished means. */
    dueOn: string | null;
}

export interface DueDatePlanRow extends Row {
    payments: DueDateRow[];
}

export interface DueDatePlanProp {
    id: number;
    name: string;
    payments: { id: number; name: string; dueOn: string | null }[];
}

export function toDueDatePlanRows(plans: DueDatePlanProp[]): DueDatePlanRow[] {
    return plans.map((plan) => ({
        ...toRows([plan])[0],
        payments: plan.payments.map((payment) => ({
            ...toRows([payment])[0],
            dueOn: payment.dueOn,
        })),
    }));
}

/** How many of a plan's payments are still waiting for a date. */
export function missingDueDates(plan: DueDatePlanRow): number {
    return plan.payments.filter((payment) => payment.dueOn === null).length;
}

/** Every payment on screen, against the date it was given. */
export function toDueDatesPayload(plans: DueDatePlanRow[]): Record<number, string | null> {
    const dates: Record<number, string | null> = {};

    for (const plan of plans) {
        for (const payment of plan.payments) {
            if (payment.id !== null) {
                dates[payment.id] = payment.dueOn;
            }
        }
    }

    return dates;
}
