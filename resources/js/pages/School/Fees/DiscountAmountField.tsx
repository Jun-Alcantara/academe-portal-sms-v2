import { Field, MoneyInput, PercentInput, Radio } from '@/components/ui';
import type { DiscountKind, DiscountRow } from './discountTypes';

const KINDS: Record<DiscountKind, string> = {
    percentage: 'A percentage',
    fixed: 'A fixed amount',
};

/**
 * How much a discount takes off: either a percentage or a fixed sum, never
 * both. Switching between the two empties the box, because 50 means half
 * in one and fifty pesos in the other.
 */
export function DiscountAmountField({
    row,
    error,
    onChange,
}: {
    row: DiscountRow;
    error?: string;
    onChange: (row: DiscountRow) => void;
}) {
    const id = `discount-amount-${row.key}`;

    return (
        <div className="space-y-3">
            <fieldset>
                <legend className="text-foreground mb-2 text-sm font-medium">Takes off</legend>
                <div className="flex flex-wrap gap-x-6 gap-y-2">
                    {(Object.keys(KINDS) as DiscountKind[]).map((kind) => (
                        <Radio
                            key={kind}
                            id={`${id}-${kind}`}
                            name={`${id}-kind`}
                            label={KINDS[kind]}
                            checked={row.kind === kind}
                            onChange={() => onChange({ ...row, kind, amount: null })}
                        />
                    ))}
                </div>
            </fieldset>

            <div className="max-w-48">
                <Field
                    label={row.kind === 'percentage' ? 'Percentage' : 'Amount'}
                    htmlFor={id}
                    required
                    error={error}
                >
                    {row.kind === 'percentage' ? (
                        <PercentInput
                            /* Keyed by kind, so the box starts empty after a switch. */
                            key="percentage"
                            id={id}
                            valueBasisPoints={row.amount}
                            hasError={Boolean(error)}
                            placeholder="10"
                            onChange={(amount) => onChange({ ...row, amount })}
                        />
                    ) : (
                        <MoneyInput
                            key="fixed"
                            id={id}
                            valueCentavos={row.amount}
                            hasError={Boolean(error)}
                            onChange={(amount) => onChange({ ...row, amount })}
                            onBlank={() => onChange({ ...row, amount: null })}
                        />
                    )}
                </Field>
            </div>
        </div>
    );
}
