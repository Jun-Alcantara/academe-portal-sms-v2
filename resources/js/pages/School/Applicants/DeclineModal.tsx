import { useForm } from '@inertiajs/react';
import { Button, Field, Modal, Textarea, closeOverlay } from '@/components/ui';

export const DECLINE_MODAL = 'decline-application';

interface DeclineModalProps {
    studentName: string;
    submitUrl: string;
}

/**
 * Declining, with the reason the family will read in their email.
 *
 * Closed only once the server has taken it, so a missing reason leaves the
 * box open with its complaint on show.
 */
export function DeclineModal({ studentName, submitUrl }: DeclineModalProps) {
    const form = useForm({ reason: '' });

    const submit = () =>
        form.post(submitUrl, {
            preserveScroll: true,
            onSuccess: () => closeOverlay(DECLINE_MODAL),
            // Already decided by someone else: the box has nothing left to do.
            onError: (errors) => errors.decision && closeOverlay(DECLINE_MODAL),
        });

    return (
        <Modal
            id={DECLINE_MODAL}
            title={`Decline ${studentName}?`}
            description="The guardian is emailed with your reason. This cannot be undone; the family can apply again."
            footer={
                <>
                    <Button variant="secondary" data-hs-overlay={`#${DECLINE_MODAL}`}>
                        Cancel
                    </Button>
                    <Button variant="destructive" loading={form.processing} onClick={submit}>
                        Decline
                    </Button>
                </>
            }
        >
            <Field
                label="Reason"
                htmlFor="decline-reason"
                error={form.errors.reason}
                required
                help="Write it for the family. They will read it exactly as you type it."
            >
                <Textarea
                    id="decline-reason"
                    rows={4}
                    value={form.data.reason}
                    hasError={Boolean(form.errors.reason)}
                    onChange={(event) => form.setData('reason', event.target.value)}
                />
            </Field>
        </Modal>
    );
}
