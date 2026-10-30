import { AmountList, Button, Modal, formatPeso, type AmountLine } from '@/components/ui';

export const CONFIRM_PAYMENT_MODAL = 'confirm-payment';

/**
 * The last look before a payment is saved: how much came in and how, and
 * the items it goes to. Saving cannot be undone, only voided, so the
 * cashier reads it back first. Cancel just closes the box.
 */
export function ConfirmPaymentModal({
    amount,
    paidBy,
    lines,
    processing,
    onConfirm,
}: {
    /** In centavos. */
    amount: number;
    /** "Cash", or the payment method: "GCash". */
    paidBy: string;
    lines: AmountLine[];
    processing: boolean;
    onConfirm: () => void;
}) {
    return (
        <Modal
            id={CONFIRM_PAYMENT_MODAL}
            title="Confirm payment"
            footer={
                <>
                    <Button variant="secondary" data-hs-overlay={`#${CONFIRM_PAYMENT_MODAL}`}>
                        Cancel
                    </Button>
                    <Button loading={processing} onClick={onConfirm}>
                        Confirm
                    </Button>
                </>
            }
        >
            <p className="text-foreground text-base">
                You received <span className="font-semibold tabular-nums">{formatPeso(amount)}</span> in {paidBy}.
            </p>

            <div className="mt-4">
                <AmountList lines={lines} total={{ label: 'Total', amount: formatPeso(amount) }} />
            </div>
        </Modal>
    );
}
