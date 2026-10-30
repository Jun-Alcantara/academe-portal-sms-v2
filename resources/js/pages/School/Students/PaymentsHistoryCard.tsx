import { ActivityList, Card, formatPeso } from '@/components/ui';
import type { PaymentRow } from '../Payments/types';

/**
 * Every payment the student has made, newest first, read the way the
 * History card reads: the amount, who recorded it, and when. What each one
 * paid for, and voiding one, are in the full payment history.
 */
export function PaymentsHistoryCard({ payments }: { payments: PaymentRow[] }) {
    return (
        <Card title="Payments History">
            <ActivityList
                empty="No payments yet."
                items={payments.map((payment) => ({
                    id: payment.id,
                    title: formatPeso(payment.amount),
                    body: payment.voided ? (
                        <>
                            Recorded by {payment.recordedBy}, voided by {payment.voided.by}
                        </>
                    ) : (
                        <>Recorded by {payment.recordedBy}</>
                    ),
                    at: payment.recordedAt,
                }))}
            />
        </Card>
    );
}
