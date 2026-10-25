import { AmountList, formatPeso } from '@/components/ui';
import type { PaymentLine } from './types';

/**
 * When the payments fall and what each comes to: anything due at
 * enrollment first, then each of the plan's payments in order.
 */
export function PaymentsList({ payments }: { payments: PaymentLine[] }) {
    const total = payments.reduce((sum, payment) => sum + payment.amount, 0);

    return (
        <AmountList
            lines={payments.map((payment) => ({
                key: payment.key,
                label: payment.name,
                note: payment.dueOn,
                amount: formatPeso(payment.amount),
            }))}
            total={{ label: 'Total', amount: formatPeso(total) }}
            empty="No payments to make."
        />
    );
}
