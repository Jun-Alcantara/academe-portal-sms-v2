import { useForm } from '@inertiajs/react';
import { useEffect } from 'react';
import { Alert, Button, Field, Modal, Textarea, closeOverlay, formatPeso } from '@/components/ui';
import { PaymentsMade } from '../PaymentsMade';
import type { PaymentRow } from '../types';
import type { ExtraChargeRow } from './types';

export const REMOVE_CHARGE_MODAL = 'remove-extra-charge';

/**
 * Removing an extra charge added by mistake, with a reason. It stays on
 * record, marked as removed, and is no longer owed.
 *
 * Once anything has been paid towards it, it cannot be removed until that
 * payment is voided, so instead of the question the box lists those
 * payments, each with its Void button for staff who may void.
 *
 * One box per page, told which charge by whoever opens it.
 */
export function RemoveChargeModal({
    charge,
    onVoid,
}: {
    charge: ExtraChargeRow | null;
    onVoid: (payment: PaymentRow) => void;
}) {
    const form = useForm({ reason: '' });
    const errors = form.errors as Record<string, string | undefined>;
    const paidTowards = charge !== null && charge.paid > 0;

    // One form serves every charge: a reason or refusal typed for one never carries to the next.
    const clear = () => {
        form.reset();
        form.clearErrors();
    };
    // eslint-disable-next-line react-hooks/exhaustive-deps
    useEffect(clear, [charge?.id]);

    const submit = () =>
        charge?.removeUrl &&
        form.post(charge.removeUrl, {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                closeOverlay(REMOVE_CHARGE_MODAL);
            },
        });

    return (
        <Modal
            id={REMOVE_CHARGE_MODAL}
            width={paidTowards ? 'wide' : 'default'}
            title={
                paidTowards
                    ? `${charge.label} has been paid towards`
                    : `Remove ${charge?.label ?? 'charge'}?`
            }
            description={
                paidTowards
                    ? `${formatPeso(charge.paid)} has been paid on it. Void the payments below first; then it can be removed. Voiding a payment cancels all of it, so anything else it paid for is owed again.`
                    : "It will no longer be owed. It stays on the student's record, marked as removed."
            }
            footer={
                paidTowards ? (
                    <Button variant="secondary" data-hs-overlay={`#${REMOVE_CHARGE_MODAL}`}>
                        Close
                    </Button>
                ) : (
                    <>
                        <Button
                            variant="secondary"
                            data-hs-overlay={`#${REMOVE_CHARGE_MODAL}`}
                            onClick={clear}
                        >
                            Keep it
                        </Button>
                        <Button variant="destructive" loading={form.processing} onClick={submit}>
                            Remove charge
                        </Button>
                    </>
                )
            }
        >
            {paidTowards ? (
                <PaymentsMade payments={charge.payments} onVoid={onVoid} />
            ) : (
                <div className="space-y-4">
                    {errors.charge && <Alert tone="error" title={errors.charge} />}
                    <Field
                        label="Reason"
                        htmlFor="remove-charge-reason"
                        required
                        error={errors.reason}
                    >
                        <Textarea
                            id="remove-charge-reason"
                            rows={3}
                            value={form.data.reason}
                            hasError={Boolean(errors.reason)}
                            onChange={(event) => form.setData('reason', event.target.value)}
                        />
                    </Field>
                </div>
            )}
        </Modal>
    );
}
