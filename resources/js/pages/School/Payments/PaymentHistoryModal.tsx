import { Modal } from '@/components/ui';
import { PaymentsMade } from './PaymentsMade';
import type { PaymentRow } from './types';

export const PAYMENT_HISTORY_MODAL = 'payment-history';

/**
 * Every payment the student has made, newest first, voided ones included.
 * Kept out of the way of the counter until the cashier asks for it; a
 * mistake can be voided from here.
 */
export function PaymentHistoryModal({
    payments,
    onVoid,
}: {
    payments: PaymentRow[];
    onVoid: (payment: PaymentRow) => void;
}) {
    return (
        <Modal id={PAYMENT_HISTORY_MODAL} title="Payment history" width="wide">
            <PaymentsMade payments={payments} onVoid={onVoid} />
        </Modal>
    );
}
