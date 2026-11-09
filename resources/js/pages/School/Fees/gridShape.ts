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
): PriceGridRow[] {
    return rows.map((row) => ({
        key: row.key,
        label: row.name,
        option: row.optionName ?? undefined,
        /* Rows of one fee item merge their name cell, so a Uniform in
           three sizes reads as one uniform rather than three. */
        groupKey: String(row.feeItemId),
        note: describeScheduleRow(row, nameOf),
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
