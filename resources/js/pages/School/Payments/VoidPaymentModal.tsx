import { useForm } from '@inertiajs/react';
import { Button, Field, Modal, Textarea, closeOverlay, formatPeso } from '@/components/ui';
import type { PaymentRow } from './types';

export const VOID_PAYMENT_MODAL = 'void-payment';

/**
 * Voiding a payment made by mistake. What it paid is owed again, the
 * payment stays on record marked as voided, and the family is emailed the
 * reason, so the reason is required.
 *
 * One box per page, told which payment by whoever opens it.
 */
export function VoidPaymentModal({ payment }: { payment: PaymentRow | null }) {
    const form = useForm({ reason: '' });

    const submit = () =>
        payment?.voidUrl &&
        form.post(payment.voidUrl, {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                closeOverlay(VOID_PAYMENT_MODAL);
            },
        });

    return (
        <Modal
            id={VOID_PAYMENT_MODAL}
            title={payment ? `Void invoice no. ${payment.orNumber}?` : 'Void payment?'}
            description={
                payment
                    ? `${formatPeso(payment.amount)} goes back to being owed. The payment stays on record, marked as voided, and its invoice no. cannot be used again. The family is emailed the reason.`
                    : undefined
            }
            footer={
                <>
                    <Button variant="secondary" data-hs-overlay={`#${VOID_PAYMENT_MODAL}`}>
                        Cancel
                    </Button>
                    <Button variant="destructive" loading={form.processing} onClick={submit}>
                        Void payment
                    </Button>
                </>
            }
        >
            <Field
                label="Reason"
                htmlFor="void-reason"
                required
                error={form.errors.reason}
                help="The family reads it in the email, exactly as you type it."
            >
                <Textarea
                    id="void-reason"
                    rows={3}
                    value={form.data.reason}
                    hasError={Boolean(form.errors.reason)}
                    onChange={(event) => form.setData('reason', event.target.value)}
                />
            </Field>
        </Modal>
    );
}
