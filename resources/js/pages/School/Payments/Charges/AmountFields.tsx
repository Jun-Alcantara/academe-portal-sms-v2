import { Field, MoneyInput, Textarea, formatPeso } from '@/components/ui';

/**
 * The amount charged, filled in from the fee setup where it can be. Typed
 * away from that, a reason is asked for, so anyone reading the charge later
 * can see why it differs.
 */
export function AmountFields({
    amount,
    suggested,
    unpriced,
    reason,
    errors,
    onAmount,
    onReason,
}: {
    amount: number | null;
    /** What the fee setup gives; null when there is nothing to go on. */
    suggested: number | null;
    /** An item with no price of its own and none on the student's plan. */
    unpriced: boolean;
    reason: string;
    errors: { amount?: string; reason?: string };
    onAmount: (amount: number | null) => void;
    onReason: (reason: string) => void;
}) {
    const differs = suggested !== null && amount !== null && amount !== suggested;

    return (
        <>
            <Field
                label="Amount"
                htmlFor="charge-amount"
                required
                error={errors.amount}
                help={unpriced ? 'No price is set for this. Type the amount.' : undefined}
            >
                <MoneyInput
                    id="charge-amount"
                    valueCentavos={amount}
                    hasError={Boolean(errors.amount)}
                    onChange={onAmount}
                    onBlank={() => onAmount(null)}
                />
            </Field>

            {differs && (
                <Field
                    label="Reason"
                    htmlFor="charge-reason"
                    required
                    error={errors.reason}
                    help={`Original ${formatPeso(suggested)}`}
                >
                    <Textarea
                        id="charge-reason"
                        rows={2}
                        value={reason}
                        placeholder="Sibling hand-me-down"
                        hasError={Boolean(errors.reason)}
                        onChange={(event) => onReason(event.target.value)}
                    />
                </Field>
            )}
        </>
    );
}
