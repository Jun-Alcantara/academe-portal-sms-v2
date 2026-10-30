import { Button, Card, DatePicker, Field, Input, MoneyInput, Select, formatPeso } from '@/components/ui';
import { SaveIcon } from './paymentIcons';
import type { PaidByOption } from './types';

export interface PaymentDetails {
    paid_by: string;
    or_number: string;
    reference_number: string;
    paid_on: string;
    amount: number | null;
}

/**
 * The money itself: how much came in, how, the number on the invoice the
 * school gave, a reference for anything but cash, and the day it was paid.
 *
 * Typing the total is what spreads it over the items, oldest first, so it
 * comes first. Under the button, whether the items add up to it.
 */
export function PaymentForm({
    details,
    errors,
    paidBy,
    today,
    allocated,
    processing,
    onChange,
    onSave,
}: {
    details: PaymentDetails;
    errors: Partial<Record<keyof PaymentDetails | 'lines', string>>;
    paidBy: PaidByOption[];
    today: string;
    /** What the ticked items add up to, in centavos. */
    allocated: number;
    processing: boolean;
    onChange: (changes: Partial<PaymentDetails>) => void;
    onSave: () => void;
}) {
    const method = paidBy.find((option) => option.value === details.paid_by);
    const total = details.amount ?? 0;

    return (
        <Card title="Payment">
            <div className="space-y-4">
                <Field label="Total amount received" htmlFor="pay-amount" required error={errors.amount}>
                    <MoneyInput
                        id="pay-amount"
                        valueCentavos={details.amount}
                        hasError={Boolean(errors.amount)}
                        onChange={(amount) => onChange({ amount })}
                    />
                </Field>

                <Field label="Paid by" htmlFor="pay-by" required error={errors.paid_by}>
                    <Select
                        id="pay-by"
                        value={details.paid_by}
                        options={paidBy}
                        onChange={(event) => onChange({ paid_by: event.target.value })}
                    />
                </Field>

                {method && !method.isCash && (
                    <Field
                        label="Reference no."
                        htmlFor="pay-reference"
                        required
                        help="The transaction reference, or the check number."
                        error={errors.reference_number}
                    >
                        <Input
                            id="pay-reference"
                            value={details.reference_number}
                            hasError={Boolean(errors.reference_number)}
                            onChange={(event) => onChange({ reference_number: event.target.value })}
                        />
                    </Field>
                )}

                <Field
                    label="Invoice no."
                    htmlFor="pay-or"
                    required
                    help="From the invoice you gave the family. An old OR stamped as an invoice counts too."
                    error={errors.or_number}
                >
                    <Input
                        id="pay-or"
                        value={details.or_number}
                        hasError={Boolean(errors.or_number)}
                        onChange={(event) => onChange({ or_number: event.target.value })}
                    />
                </Field>

                <Field label="Payment date" htmlFor="pay-date" required error={errors.paid_on}>
                    <DatePicker
                        id="pay-date"
                        value={details.paid_on}
                        max={today}
                        hasError={Boolean(errors.paid_on)}
                        onChange={(paidOn) => onChange({ paid_on: paidOn })}
                    />
                </Field>

                <div className="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <Allocation allocated={allocated} total={total} error={errors.lines} />
                    <Button loading={processing} disabled={total <= 0} onClick={onSave}>
                        {!processing && <SaveIcon />}
                        Save payment
                    </Button>
                </div>
            </div>
        </Card>
    );
}

/** Whether the ticked items add up to the money received. */
function Allocation({ allocated, total, error }: { allocated: number; total: number; error?: string }) {
    if (error) {
        return <p className="text-destructive text-xs">{error}</p>;
    }

    if (total <= 0) {
        return null;
    }

    return allocated === total ? (
        <p className="text-muted-foreground text-xs">The ticked items add up to {formatPeso(total)}.</p>
    ) : (
        <p className="text-destructive text-xs">
            The ticked items add up to {formatPeso(allocated)}, not {formatPeso(total)}.
        </p>
    );
}
