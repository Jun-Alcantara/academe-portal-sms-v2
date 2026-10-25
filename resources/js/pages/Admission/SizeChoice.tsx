import { Card, Field, Select } from '@/components/ui';
import type { FeeRow, GradeLevelFees } from './types';

/** One thing sold in sizes, such as the uniform, with its sizes in the school's order. */
interface SizedItem {
    feeItemId: string;
    name: string;
    sizes: FeeRow[];
}

/**
 * The things the grade level sells in sizes, asked before the payment plans
 * so each plan can show one exact price instead of a range. Draws nothing
 * when nothing comes in sizes.
 */
export function SizeChoice({
    fees,
    picked,
    errors,
    onPick,
}: {
    fees: GradeLevelFees | undefined;
    picked: Record<string, number>;
    errors: Record<string, string>;
    onPick: (feeItemId: string, optionId: number) => void;
}) {
    const items = sizedItems(fees);

    if (items.length === 0) {
        return null;
    }

    return (
        <Card
            title="Sizes"
            description="Choose a size for each. The payment plans below are priced on them."
        >
            <div className="grid gap-4 sm:grid-cols-2">
                {items.map((item) => {
                    const id = `size-${item.feeItemId}`;

                    return (
                        <Field
                            key={item.feeItemId}
                            label={item.name}
                            htmlFor={id}
                            required
                            error={errors[`sizes.${item.feeItemId}`]}
                        >
                            <Select
                                id={id}
                                value={String(picked[item.feeItemId] ?? '')}
                                placeholder="Choose a size"
                                hasError={Boolean(errors[`sizes.${item.feeItemId}`])}
                                options={item.sizes.map((size) => ({
                                    value: String(size.optionId),
                                    label: size.option ?? '',
                                }))}
                                onChange={(event) =>
                                    onPick(item.feeItemId, Number(event.target.value))
                                }
                            />
                        </Field>
                    );
                })}
            </div>
        </Card>
    );
}

/** The grade level's rows that come in sizes, one entry per thing. */
export function sizedItems(fees: GradeLevelFees | undefined): SizedItem[] {
    const items = new Map<string, SizedItem>();

    for (const row of fees?.rows ?? []) {
        if (row.optionId === null) {
            continue;
        }

        const item = items.get(row.groupKey) ?? {
            feeItemId: row.groupKey,
            name: row.label,
            sizes: [],
        };
        item.sizes.push(row);
        items.set(row.groupKey, item);
    }

    return [...items.values()];
}
