import type { BulkChargeForm, FeeItemChoice } from './types';

/** Errors that belong to the first step, so a refusal on them goes back there. */
const FIRST_STEP = [
    'school_year_id',
    'fee_item_id',
    'fee_item_option_id',
    'amount',
    'due_on',
    'target_',
];

export const isFirstStepError = (key: string) => FIRST_STEP.some((part) => key.startsWith(part));

/**
 * Whether step one says enough to list the students: an item, its size
 * when it has sizes, an amount, a due date, and who it is for.
 */
export function readyToCheck(data: BulkChargeForm, item: FeeItemChoice | undefined): boolean {
    const hasSize =
        item !== undefined &&
        (item.options.length === 0 ||
            item.options.some((size) => size.id === data.fee_item_option_id));

    return (
        hasSize &&
        (data.amount ?? 0) > 0 &&
        data.due_on !== '' &&
        (data.target_type === 'school' || data.target_ids.length > 0)
    );
}
