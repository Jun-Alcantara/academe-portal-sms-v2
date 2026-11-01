import { Alert, DatePicker, Field, MoneyInput, Select } from '@/components/ui';
import type { BulkChargeForm, FeeItemChoice, Named } from './types';

type ChargePart = Pick<
    BulkChargeForm,
    'school_year_id' | 'fee_item_id' | 'fee_item_option_id' | 'amount' | 'due_on'
>;

/**
 * The charge itself: which school year, what for, the size when it comes
 * in sizes, how much and when it is due. The year is only asked for when
 * more than one takes changes. Picking a size fills in its price, which
 * can still be changed.
 */
export function BulkChargeFields({
    data,
    errors,
    years,
    feeItems,
    today,
    onChange,
}: {
    data: ChargePart;
    errors: Partial<Record<keyof ChargePart, string>>;
    years: Named[];
    feeItems: FeeItemChoice[];
    today: string;
    onChange: (changes: Partial<ChargePart>) => void;
}) {
    const item = feeItems.find((feeItem) => feeItem.id === data.fee_item_id);
    const options = item?.options ?? [];

    const pickItem = (id: number) =>
        onChange({ fee_item_id: id, fee_item_option_id: null, amount: null });

    const pickOption = (id: number) =>
        onChange({
            fee_item_option_id: id,
            amount: options.find((option) => option.id === id)?.price ?? data.amount,
        });

    return (
        <div className="space-y-4">
            {/* With one year there is no box to show a refusal against, so it shows on its own. */}
            {years.length <= 1 && errors.school_year_id && (
                <Alert tone="error" title={errors.school_year_id} />
            )}
            {years.length > 1 && (
                <Field
                    label="School year"
                    htmlFor="bulk-year"
                    required
                    error={errors.school_year_id}
                >
                    <Select
                        id="bulk-year"
                        value={String(data.school_year_id ?? '')}
                        options={asOptions(years)}
                        hasError={Boolean(errors.school_year_id)}
                        onChange={(event) =>
                            onChange({ school_year_id: Number(event.target.value) })
                        }
                    />
                </Field>
            )}

            <Field label="Fee item" htmlFor="bulk-item" required error={errors.fee_item_id}>
                <Select
                    id="bulk-item"
                    value={String(data.fee_item_id ?? '')}
                    placeholder="Pick a fee item"
                    options={asOptions(feeItems)}
                    hasError={Boolean(errors.fee_item_id)}
                    onChange={(event) => pickItem(Number(event.target.value))}
                />
            </Field>

            {options.length > 0 && (
                <Field
                    label="Size"
                    htmlFor="bulk-size"
                    required
                    help="One size for everyone this charge reaches."
                    error={errors.fee_item_option_id}
                >
                    <Select
                        id="bulk-size"
                        value={String(data.fee_item_option_id ?? '')}
                        placeholder="Pick a size"
                        options={asOptions(options)}
                        hasError={Boolean(errors.fee_item_option_id)}
                        onChange={(event) => pickOption(Number(event.target.value))}
                    />
                </Field>
            )}

            <div className="grid gap-4 sm:grid-cols-2">
                <Field
                    label="Amount per student"
                    htmlFor="bulk-amount"
                    required
                    error={errors.amount}
                >
                    <MoneyInput
                        id="bulk-amount"
                        valueCentavos={data.amount}
                        hasError={Boolean(errors.amount)}
                        onChange={(amount) => onChange({ amount })}
                        onBlank={() => onChange({ amount: null })}
                    />
                </Field>

                <Field label="Due date" htmlFor="bulk-due" required error={errors.due_on}>
                    <DatePicker
                        id="bulk-due"
                        value={data.due_on}
                        min={today}
                        hasError={Boolean(errors.due_on)}
                        onChange={(dueOn) => onChange({ due_on: dueOn })}
                    />
                </Field>
            </div>
        </div>
    );
}

const asOptions = (choices: Named[]) =>
    choices.map((choice) => ({ value: String(choice.id), label: choice.name }));
