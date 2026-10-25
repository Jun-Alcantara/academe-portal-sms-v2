import { Field, Select, formatPeso } from '@/components/ui';
import type { PickedSizes, SizeGroup } from './enrollChoices';

/**
 * A size for each thing that comes in sizes on the chosen plan, such as the
 * uniform. The student is charged for the size picked, at its price on the
 * plan. Settled on SV-028.
 */
export function SizeFields({
    groups,
    picked,
    errors,
    onPick,
}: {
    groups: SizeGroup[];
    picked: PickedSizes;
    errors: Record<string, string | undefined>;
    onPick: (feeItemId: number, optionId: number) => void;
}) {
    if (groups.length === 0) {
        return null;
    }

    return (
        <div className="grid gap-4 sm:grid-cols-2">
            {groups.map((group) => {
                const id = `size-${group.feeItemId}`;

                return (
                    <Field
                        key={group.feeItemId}
                        label={group.name}
                        htmlFor={id}
                        error={errors[`sizes.${group.feeItemId}`]}
                    >
                        <Select
                            id={id}
                            value={String(picked[String(group.feeItemId)] ?? '')}
                            options={group.options.map((option) => ({
                                value: String(option.id),
                                label: `${option.name} (${formatPeso(option.price)})`,
                            }))}
                            onChange={(event) =>
                                onPick(group.feeItemId, Number(event.target.value))
                            }
                        />
                    </Field>
                );
            })}
        </div>
    );
}
