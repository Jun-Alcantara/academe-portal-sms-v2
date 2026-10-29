import { AmountList, formatPeso } from '@/components/ui';
import type { PaymentLine } from './types';

/**
 * When the payments fall, what each comes to, and how far each has been
 * paid: anything due at enrollment first, then each of the plan's payments
 * in order.
 */
export function PaymentsList({ payments }: { payments: PaymentLine[] }) {
    const total = payments.reduce((sum, payment) => sum + payment.amount, 0);

    return (
        <AmountList
            lines={payments.map((payment) => ({
                key: payment.key,
                label: payment.name,
                note: <DueNote payment={payment} />,
                amount: formatPeso(payment.amount),
            }))}
            total={{ label: 'Total', amount: formatPeso(total) }}
            empty="No payments to make."
        />
    );
}

/** "Due Aug 1, 2026", then how far it has been paid, or that it is overdue. */
function DueNote({ payment }: { payment: PaymentLine }) {
    const left = payment.amount - payment.paid;
    const paidPart =
        payment.paid === 0 ? null : left <= 0 ? 'Paid' : `${formatPeso(payment.paid)} paid, ${formatPeso(left)} left`;

    return (
        <>
            Due {payment.dueOn}
            {paidPart && <> &middot; {paidPart}</>}
            {payment.overdue && <span className="text-destructive"> &middot; Overdue</span>}
        </>
    );
}
