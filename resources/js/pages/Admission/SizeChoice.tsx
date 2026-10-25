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
 * so each plan can show one exact price instead of a range. A thing with
 * only one size has nothing to choose, so it is not asked; that size is
 * taken. Draws nothing when nothing has a choice.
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
    const items = sizedItems(fees).filter((item) => item.sizes.length > 1);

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

/**
 * The size a thing is priced at: the one picked, or its only size when it
 * has just one, which is never asked. Undefined while a choice is unmade.
 */
export function sizeOf(item: SizedItem, picked: Record<string, number>): number | undefined {
    return (
        picked[item.feeItemId] ??
        (item.sizes.length === 1 ? (item.sizes[0].optionId ?? undefined) : undefined)
    );
}
