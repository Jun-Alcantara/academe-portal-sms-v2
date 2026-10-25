import { Checkbox, Field, Select } from '@/components/ui';
import { discountLabel, type DiscountChoice } from './types';

/**
 * The discounts to give the student, picked from the school's list, never
 * typed. One at most unless the school is allowed more: then a tick per
 * discount, otherwise a single pick with "No discount" first.
 */
export function DiscountPicker({
    choices,
    allowsMultiple,
    picked,
    error,
    onChange,
}: {
    choices: DiscountChoice[];
    allowsMultiple: boolean;
    picked: number[];
    error?: string;
    onChange: (picked: number[]) => void;
}) {
    if (choices.length === 0) {
        return null;
    }

    if (!allowsMultiple) {
        return (
            <Field
                label="Discount"
                htmlFor="discount"
                error={error}
                help="Your school gives each student one discount at most."
            >
                <Select
                    id="discount"
                    value={picked.length > 0 ? String(picked[0]) : ''}
                    options={[
                        { value: '', label: 'No discount' },
                        ...choices.map((choice) => ({
                            value: String(choice.id),
                            label: discountLabel(choice),
                        })),
                    ]}
                    onChange={(event) =>
                        onChange(event.target.value ? [Number(event.target.value)] : [])
                    }
                />
            </Field>
        );
    }

    const toggle = (id: number) =>
        onChange(picked.includes(id) ? picked.filter((one) => one !== id) : [...picked, id]);

    return (
        <Field
            label="Discounts"
            htmlFor={`discount-${choices[0].id}`}
            error={error}
            help="Taken off one after another, in your school's order."
        >
            <div className="space-y-2">
                {choices.map((choice) => (
                    <Checkbox
                        key={choice.id}
                        id={`discount-${choice.id}`}
                        label={discountLabel(choice)}
                        checked={picked.includes(choice.id)}
                        onChange={() => toggle(choice.id)}
                    />
                ))}
            </div>
        </Field>
    );
}
