import { useForm } from '@inertiajs/react';
import { Button, Field, Modal, Textarea, closeOverlay } from '@/components/ui';

interface CancelEnrollmentModalProps {
    id: string;
    studentName: string;
    schoolYear: string;
    submitUrl: string;
}

/**
 * Cancelling an enrollment made by mistake, with the reason kept in the
 * history. Closed only once the server has taken it, so a missing reason
 * leaves the box open with its complaint on show.
 */
export function CancelEnrollmentModal({
    id,
    studentName,
    schoolYear,
    submitUrl,
}: CancelEnrollmentModalProps) {
    const form = useForm({ reason: '' });

    const submit = () =>
        form.post(submitUrl, {
            preserveScroll: true,
            onSuccess: () => closeOverlay(id),
            // Refused for another reason (paid, already cancelled): the page says why.
            onError: (errors) => errors.enrollment && closeOverlay(id),
        });

    return (
        <Modal
            id={id}
            title={`Cancel ${studentName}'s enrollment?`}
            description={`Their section, fees and discounts for ${schoolYear} are removed, and they go back to Pending enrollment so you can enroll them again. The student and their number stay.`}
            footer={
                <>
                    <Button variant="secondary" data-hs-overlay={`#${id}`}>
                        Keep it
                    </Button>
                    <Button variant="destructive" loading={form.processing} onClick={submit}>
                        Cancel enrollment
                    </Button>
                </>
            }
        >
            <Field
                label="Reason"
                htmlFor={`${id}-reason`}
                error={form.errors.reason}
                required
                help="Kept in the student's history."
            >
                <Textarea
                    id={`${id}-reason`}
                    rows={3}
                    value={form.data.reason}
                    hasError={Boolean(form.errors.reason)}
                    onChange={(event) => form.setData('reason', event.target.value)}
                />
            </Field>
        </Modal>
    );
}
