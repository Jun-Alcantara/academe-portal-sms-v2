import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button, Field, Select } from '@/components/ui';
import { discountLabel, type DiscountChoice } from './types';

/**
 * Giving the student one of the school's discounts. Picked from the list,
 * never typed; the fees are worked out again as soon as it is given.
 */
export function GiveDiscountForm({
    recordId,
    choices,
    submitUrl,
}: {
    recordId: number;
    choices: DiscountChoice[];
    submitUrl: string;
}) {
    const form = useForm({ discount_type_id: '' });
    const id = `give-discount-${recordId}`;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(submitUrl, { preserveScroll: true, onSuccess: () => form.reset() });
    };

    return (
        <form onSubmit={submit} className="mt-4">
            <Field label="Give a discount" htmlFor={id} error={form.errors.discount_type_id}>
                <div className="flex gap-2">
                    <Select
                        id={id}
                        placeholder="Pick one"
                        value={form.data.discount_type_id}
                        hasError={Boolean(form.errors.discount_type_id)}
                        options={choices.map((choice) => ({
                            value: String(choice.id),
                            label: discountLabel(choice),
                        }))}
                        onChange={(event) => form.setData('discount_type_id', event.target.value)}
                    />
                    <Button
                        type="submit"
                        variant="secondary"
                        loading={form.processing}
                        disabled={form.data.discount_type_id === ''}
                    >
                        Give
                    </Button>
                </div>
            </Field>
        </form>
    );
}
