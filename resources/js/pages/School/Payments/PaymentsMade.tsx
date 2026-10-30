import { Badge, Button, formatPeso } from '@/components/ui';
import type { PaymentRow } from './types';

/**
 * A student's payments, newest first: how much, the invoice no., how it came,
 * and what it paid for. A voided one stays, struck through, with who
 * voided it and why.
 */
export function PaymentsMade({
    payments,
    onVoid,
}: {
    payments: PaymentRow[];
    /** Opens the void box for a payment; only offered where the payment allows it. */
    onVoid: (payment: PaymentRow) => void;
}) {
    if (payments.length === 0) {
        return <p className="text-muted-foreground text-sm">No payments yet.</p>;
    }

    return (
        <ul className="divide-card-divider -my-3 divide-y">
            {payments.map((payment) => (
                <li key={payment.id} className="py-3">
                    <PaymentHeading payment={payment} onVoid={onVoid} />

                    <ul className="text-muted-foreground mt-1.5 space-y-0.5 text-xs">
                        {payment.lines.map((line) => (
                            <li key={line.id} className="flex justify-between gap-4">
                                <span>{line.label}</span>
                                <span className="tabular-nums">{formatPeso(line.amount)}</span>
                            </li>
                        ))}
                    </ul>

                    {payment.voided && (
                        <p className="border-destructive text-muted-foreground mt-2 border-s-2 ps-2 text-xs">
                            Voided by {payment.voided.by} on {payment.voided.on}: {payment.voided.reason}
                        </p>
                    )}
                </li>
            ))}
        </ul>
    );
}

function PaymentHeading({ payment, onVoid }: { payment: PaymentRow; onVoid: (payment: PaymentRow) => void }) {
    const amountLook = payment.voided ? 'text-muted-foreground line-through' : 'text-foreground';

    return (
        <div className="flex flex-wrap items-start justify-between gap-2">
            <div className="min-w-0">
                <p className="flex flex-wrap items-center gap-2 text-sm">
                    <span className={`font-medium tabular-nums ${amountLook}`}>{formatPeso(payment.amount)}</span>
                    <span className="text-muted-foreground">Invoice no. {payment.orNumber}</span>
                    {payment.voided && <Badge tone="error">Voided</Badge>}
                </p>
                <p className="text-muted-foreground text-xs">
                    {payment.paidOn} &middot; {payment.category}
                    {payment.reference && <> ({payment.reference})</>} &middot; Recorded by{' '}
                    {payment.recordedBy}
                </p>
            </div>

            {payment.voidUrl && (
                <Button variant="ghost-destructive" size="sm" onClick={() => onVoid(payment)}>
                    Void
                </Button>
            )}
        </div>
    );
}
