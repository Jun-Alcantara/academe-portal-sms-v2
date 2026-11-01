import { Field, Select } from '@/components/ui';
import type { ChargeItem } from './types';

/**
 * What the charge is for: the fee item, and its size when it comes in sizes.
 * Picking another item clears the size, since sizes belong to one item.
 */
export function ItemFields({
    feeItems,
    itemId,
    optionId,
    errors,
    onPick,
}: {
    feeItems: ChargeItem[];
    itemId: string;
    optionId: string;
    errors: { fee_item_id?: string; fee_item_option_id?: string };
    onPick: (changes: { fee_item_id?: string; fee_item_option_id: string }) => void;
}) {
    const item = feeItems.find((candidate) => String(candidate.id) === itemId);

    return (
        <>
            <Field label="Fee item" htmlFor="charge-item" required error={errors.fee_item_id}>
                <Select
                    id="charge-item"
                    placeholder="Pick one"
                    value={itemId}
                    hasError={Boolean(errors.fee_item_id)}
                    options={feeItems.map((choice) => ({
                        value: String(choice.id),
                        label: choice.name,
                    }))}
                    onChange={(event) =>
                        onPick({ fee_item_id: event.target.value, fee_item_option_id: '' })
                    }
                />
            </Field>

            {item && item.options.length > 0 && (
                <Field
                    label="Size"
                    htmlFor="charge-size"
                    required
                    error={errors.fee_item_option_id}
                >
                    <Select
                        id="charge-size"
                        placeholder="Pick a size"
                        value={optionId}
                        hasError={Boolean(errors.fee_item_option_id)}
                        options={item.options.map((option) => ({
                            value: String(option.id),
                            label: option.name,
                        }))}
                        onChange={(event) => onPick({ fee_item_option_id: event.target.value })}
                    />
                </Field>
            )}
        </>
    );
}
