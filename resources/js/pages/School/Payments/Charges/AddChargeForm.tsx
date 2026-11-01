import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Alert, Button, Card, DatePicker, Field, Input, Select } from '@/components/ui';
import { AmountFields } from './AmountFields';
import { ItemFields } from './ItemFields';
import { suggestedAmount, type ChargeDraft, type ChargeItem, type ChargeYear } from './types';

/**
 * Adding a charge to the student: the fee item, its size when it comes in
 * sizes, how many, the amount and when it is due. Picking any of the first
 * three fills the amount in again from the fee setup. The year is only
 * asked for when the student is enrolled in more than one that is open.
 */
export function AddChargeForm({
    years,
    feeItems,
    today,
    saveUrl,
}: {
    years: ChargeYear[];
    feeItems: ChargeItem[];
    today: string;
    saveUrl: string;
}) {
    const form = useForm<ChargeDraft>({
        student_year_id: String(years[0].id),
        fee_item_id: '',
        fee_item_option_id: '',
        quantity: '1',
        amount: null,
        reason: '',
        due_on: today,
    });
    const errors = form.errors as Record<string, string | undefined>;
    const item = feeItems.find((candidate) => String(candidate.id) === form.data.fee_item_id);
    const suggested = suggestedAmount(feeItems, form.data);

    // A filled-in amount follows what is picked; one staff typed for an item
    // with no price stays, since there is nothing to fill it in again with.
    const pick = (changes: Partial<ChargeDraft>) => {
        const next = { ...form.data, ...changes };
        const typed = changes.fee_item_id === undefined && suggested === null;
        form.setData({
            ...next,
            amount: suggestedAmount(feeItems, next) ?? (typed ? form.data.amount : null),
        });
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const differs = suggested !== null && form.data.amount !== suggested;

        form.transform((data) => ({
            ...data,
            fee_item_option_id: data.fee_item_option_id === '' ? null : data.fee_item_option_id,
            quantity: Number(data.quantity),
            reason: differs ? data.reason : null,
        }));
        form.post(saveUrl, { preserveScroll: true, onSuccess: () => form.reset() });
    };

    return (
        <Card title="Add a charge">
            <form onSubmit={submit} className="space-y-4">
                {errors.charge && <Alert tone="error" title={errors.charge} />}

                {years.length > 1 && (
                    <Field label="School year" htmlFor="charge-year" error={errors.student_year_id}>
                        <Select
                            id="charge-year"
                            value={form.data.student_year_id}
                            options={years.map((year) => ({
                                value: String(year.id),
                                label: year.label,
                            }))}
                            onChange={(event) => pick({ student_year_id: event.target.value })}
                        />
                    </Field>
                )}

                <ItemFields
                    feeItems={feeItems}
                    itemId={form.data.fee_item_id}
                    optionId={form.data.fee_item_option_id}
                    errors={errors}
                    onPick={pick}
                />

                <Field label="Quantity" htmlFor="charge-quantity" required error={errors.quantity}>
                    <Input
                        id="charge-quantity"
                        type="number"
                        min={1}
                        max={99}
                        value={form.data.quantity}
                        hasError={Boolean(errors.quantity)}
                        onChange={(event) => pick({ quantity: event.target.value })}
                    />
                </Field>

                <AmountFields
                    amount={form.data.amount}
                    suggested={suggested}
                    unpriced={item !== undefined && item.options.length === 0 && suggested === null}
                    reason={form.data.reason}
                    errors={{ amount: errors.amount, reason: errors.reason }}
                    onAmount={(amount) => form.setData('amount', amount)}
                    onReason={(reason) => form.setData('reason', reason)}
                />

                <Field label="Due" htmlFor="charge-due" required error={errors.due_on}>
                    <DatePicker
                        id="charge-due"
                        value={form.data.due_on}
                        min={today}
                        hasError={Boolean(errors.due_on)}
                        onChange={(value) => form.setData('due_on', value)}
                    />
                </Field>

                <div className="flex justify-end">
                    <Button type="submit" loading={form.processing}>
                        Add charge
                    </Button>
                </div>
            </form>
        </Card>
    );
}
