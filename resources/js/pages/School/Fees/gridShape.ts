import type { PriceGridColumn, PriceGridRow } from '@/components/ui';
import { describeScheduleRow, type AddableRow, type PlanProp } from './types';

/**
 * A grade level's list in the shape the shared price pieces read, for the
 * table and the preview alike.
 */
export function toGridRows(
    rows: AddableRow[],
    nameOf: (categoryId: number | null) => string,
    isUpfront: (rowKey: string) => boolean,
    /**
     * For a row set on the whole education level, what to say under its
     * name instead of its group. Such a row is locked.
     */
    setElsewhere: (rowKey: string) => string | null = () => null,
): PriceGridRow[] {
    /*
     * What is paid in full at enrollment goes first, since it is what a
     * family pays on the day. Otherwise the order is kept. Every size of a
     * fee item is ticked together, so its rows still arrive side by side.
     */
    const ordered = [...rows].sort(
        (a, b) => Number(isUpfront(b.key)) - Number(isUpfront(a.key)),
    );

    return ordered.map((row) => ({
        key: row.key,
        label: row.name,
        option: row.optionName ?? undefined,
        /* Rows of one fee item merge their name cell, so a Uniform in
           three sizes reads as one uniform rather than three. */
        groupKey: String(row.feeItemId),
        note: setElsewhere(row.key) ?? describeScheduleRow(row, nameOf),
        locked: setElsewhere(row.key) !== null,
        /* Paid in full at enrollment, so it is part of the total and no
           part of a monthly payment. Set per grade level; see the note
           on FeeScheduleItem. */
        splitAcrossPayments: ! isUpfront(row.key),
    }));
}

/** Each way of paying, with its payments and when they fall due. */
export function toGridColumns(plans: PlanProp[]): PriceGridColumn[] {
    return plans.map((plan) => ({
        key: String(plan.id),
        label: plan.name,
        payments: plan.payments.map((payment) => ({
            key: String(payment.id),
            label: payment.name,
            dueOn: payment.dueOn,
        })),
    }));
}
