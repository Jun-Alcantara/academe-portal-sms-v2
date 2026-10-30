import { Badge, Button, Timeline, formatPeso, type TimelineDay } from '@/components/ui';
import type { PaymentRow } from './types';

/**
 * A student's payments as a timeline, newest first: each day a heading, and
 * under it what came in that day, how, and what it paid for. A voided one
 * stays, struck through, with who voided it and why.
 */
export function PaymentsMade({
    payments,
    onVoid,
}: {
    payments: PaymentRow[];
    /** Opens the void box for a payment; only offered where the payment allows it. */
    onVoid: (payment: PaymentRow) => void;
}) {
    return <Timeline days={byDay(payments, onVoid)} empty="No payments yet." />;
}

/** Payments arrive newest first, so a day's run of them sits together. */
function byDay(payments: PaymentRow[], onVoid: (payment: PaymentRow) => void): TimelineDay[] {
    const days: TimelineDay[] = [];

    for (const payment of payments) {
        let day = days.at(-1);

        if (day?.heading !== payment.paidOn) {
            day = { key: payment.paidOn, heading: payment.paidOn, entries: [] };
            days.push(day);
        }

        day.entries.push({
            key: payment.id,
            title: <PaymentTitle payment={payment} />,
            body: <PaymentLines payment={payment} />,
            meta: <PaymentMeta payment={payment} />,
            action: payment.voidUrl && (
                <Button variant="ghost-destructive" size="sm" onClick={() => onVoid(payment)}>
                    Void
                </Button>
            ),
        });
    }

    return days;
}

function PaymentTitle({ payment }: { payment: PaymentRow }) {
    return (
        <span className="flex flex-wrap items-center gap-2">
            <span className={`tabular-nums ${payment.voided ? 'text-muted-foreground line-through' : ''}`}>
                {formatPeso(payment.amount)} in {payment.category}
            </span>
            {payment.voided && <Badge tone="error">Voided</Badge>}
        </span>
    );
}

function PaymentLines({ payment }: { payment: PaymentRow }) {
    return (
        <ul className="space-y-0.5">
            {payment.lines.map((line) => (
                <li key={line.id} className="flex justify-between gap-4">
                    <span>{line.label}</span>
                    <span className="tabular-nums">{formatPeso(line.amount)}</span>
                </li>
            ))}
        </ul>
    );
}

function PaymentMeta({ payment }: { payment: PaymentRow }) {
    return (
        <>
            <p>
                Invoice no. {payment.orNumber}
                {payment.reference && <> &middot; Reference {payment.reference}</>} &middot; Recorded by{' '}
                {payment.recordedBy}
            </p>
            {payment.voided && (
                <p className="border-destructive mt-1 border-s-2 ps-2">
                    Voided by {payment.voided.by} on {payment.voided.on}: {payment.voided.reason}
                </p>
            )}
        </>
    );
}
