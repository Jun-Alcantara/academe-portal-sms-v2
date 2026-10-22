import { newRow, toRows, type Row } from '../rows';

/**
 * The page Inertia hands back after a save or a removal. Only its props
 * are read: the fresh list, to replace what the screen is holding.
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
    options: OptionRow[];
    dependants: Dependant[];
    /** Null until it has been saved once, because there is nothing to remove yet. */
    removeUrl: string | null;
}

/** A fee item as the server sends it. */
export interface FeeItemProp {
    id: number;
    name: string;
    categoryId: number | null;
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
        options: [],
        dependants: [],
        removeUrl: null,
    };
}

export function newOptionRow(): OptionRow {
    return { ...newRow(), priceCentavos: 0 };
}

/**
 * The shape the server takes back: the changed items only, never the whole
 * list. Prices stay centavos the whole way.
 */
export function toFeeItemsPayload(rows: FeeItemRow[]) {
    return rows.map((row) => ({
        id: row.id,
        name: row.name,
        fee_category_id: row.categoryId,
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
 * Matches the name, the group it sits under, and its options' names. A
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
    /** Null until it has been saved once, because there is nothing to remove yet. */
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
 * The shape the server takes back: the changed plans only. Names and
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
    /** Null until somebody fills it in, which is what unfinished means. */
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

// --------------------------------------------------------- schedule of fees

export interface GradeLevelProp {
    id: number;
    name: string;
    /** No longer taught. Its list in this year is shown, but not editable. */
    archived: boolean;
}

/** One payment of a plan, and the day it falls due in the year on screen. */
export interface PlanPaymentProp {
    id: number;
    name: string;
    /** Null until somebody fills it in on the due dates screen. */
    dueOn: string | null;
}

export interface PlanProp {
    id: number;
    name: string;
    /** How many payments it splits into. One means paid in full. */
    paymentCount: number;
    payments: PlanPaymentProp[];
}

/** A fee group, as this screen needs it: a name to label a row with. */
export interface FeeGroupProp {
    id: number;
    name: string;
}

/**
 * One thing a grade level could be made to pay for.
 *
 * A fee item with no options is one of these. A fee item with options is
 * one per option, because the options already cost different amounts
 * before a grade level is involved.
 */
export interface AddableRow {
    /** Matches ScheduleRows::key on the server: "{item}:{option}". */
    key: string;
    feeItemId: number;
    feeItemOptionId: number | null;
    name: string;
    /** The choice this row is for (such as "Medium"), or null for a plain item. */
    optionName: string | null;
    categoryId: number | null;
    /** What the fee items screen says this option costs, if it is one. */
    suggestedCentavos: number | null;
}

/**
 * What every grade level pays for and what it costs: the grade level,
 * then the row, then the plan, in whole centavos.
 *
 * A row present with no plans under it is ordinary: something added to
 * the list that nobody has priced yet. A plan missing from a row means
 * that grade level is not charged for it on that plan.
 *
 * Keyed rather than listed because the grid asks for one cell at a time,
 * hundreds of times, on every keystroke.
 */
export type Schedules = Record<string, Record<string, Record<string, number>>>;

/**
 * The rows each grade level takes in full at enrollment rather than
 * spreading across the plan: the grade level, then its row keys. Said
 * per grade level, because Kinder may pay tuition up front while Grade 7
 * spreads it.
 */
export type Upfront = Record<string, string[]>;

/** The row key the server and the screen both use. */
export function scheduleRowKey(feeItemId: number, feeItemOptionId: number | null): string {
    return `${feeItemId}:${feeItemOptionId ?? ''}`;
}

/** That key read back out, in the shape the server takes it. */
export function parseScheduleRowKey(key: string): {
    fee_item_id: number;
    fee_item_option_id: number | null;
} {
    const [feeItemId, optionId] = key.split(':');

    return {
        fee_item_id: Number(feeItemId),
        fee_item_option_id: optionId === '' ? null : Number(optionId),
    };
}

/**
 * The small line under a row's name. Not the option, since that has a column
 * of its own, so repeating it here would say it twice. Nor how it is
 * paid, since the tick under it says that.
 */
export function describeScheduleRow(
    row: AddableRow,
    categoryName: (id: number | null) => string,
): string {
    return categoryName(row.categoryId);
}

/** One fee item and every row of it, as the Add box offers them. */
export interface AddableItem {
    feeItemId: number;
    name: string;
    categoryId: number | null;
    /** One row for a plain item; one per choice for an item with choices. */
    rows: AddableRow[];
}

/**
 * The addable rows gathered back into the fee items they came from.
 *
 * A school adds Uniform, not Uniform (Small) and then Uniform (Medium)
 * and then Uniform (Large). Picking the item puts every size on the
 * list at once, which is also how it is priced: a row each.
 */
export function groupAddableByItem(rows: AddableRow[]): AddableItem[] {
    const items: AddableItem[] = [];

    for (const row of rows) {
        const existing = items.find((item) => item.feeItemId === row.feeItemId);

        if (existing) {
            existing.rows.push(row);

            continue;
        }

        items.push({
            feeItemId: row.feeItemId,
            name: row.name,
            categoryId: row.categoryId,
            rows: [row],
        });
    }

    return items;
}

/** How many choices an item is offering: "3 sizes", or nothing at all. */
export function describeAddableItem(
    item: AddableItem,
    categoryName: (id: number | null) => string,
): string {
    const group = categoryName(item.categoryId);

    if (item.rows.length === 1 && item.rows[0].optionName === null) {
        return group;
    }

    return `${group} · ${item.rows.length} ${item.rows.length === 1 ? 'option' : 'options'}`;
}

/**
 * How the Save button reads on this screen.
 *
 * Adding and removing are said apart from pricing, because changing what
 * a grade level pays for at all is a bigger thing than changing what it
 * costs, and most of it is off screen when the button is pressed.
 */
export function describeScheduleChanges(
    added: number,
    removed: number,
    priced: number,
    marked = 0,
): string {
    const parts: string[] = [];

    if (added > 0) {
        parts.push(`${added} added`);
    }

    if (removed > 0) {
        parts.push(`${removed} removed`);
    }

    if (priced > 0) {
        parts.push(`${priced} ${priced === 1 ? 'price' : 'prices'}`);
    }

    if (marked > 0) {
        parts.push(`${marked} paid on enrollment`);
    }

    return parts.length === 0 ? 'Save' : `Save ${parts.join(', ')}`;
}
