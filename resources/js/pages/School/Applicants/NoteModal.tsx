import { useForm } from '@inertiajs/react';
import { Button, Field, Modal, Textarea, closeOverlay } from '@/components/ui';

interface NoteModalProps {
    id: string;
    title: string;
    description: string;
    /** Sending back needs a note; the waiting list does not. */
    required: boolean;
    submitLabel: string;
    submitUrl: string;
}

/**
 * Sending an application back for changes, or onto the waiting list, with
 * a note the family reads in their email and on the status page.
 *
 * Closed only once the server has taken it, so a missing note leaves the box
 * open with its complaint on show.
 */
export function NoteModal({ id, title, description, required, submitLabel, submitUrl }: NoteModalProps) {
    const form = useForm({ note: '' });

    const submit = () =>
        form.post(submitUrl, {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                closeOverlay(id);
            },
            // Already decided by someone else: the box has nothing left to do.
            onError: (errors) => errors.decision && closeOverlay(id),
        });

    return (
        <Modal
            id={id}
            title={title}
            description={description}
            footer={
                <>
                    <Button variant="secondary" data-hs-overlay={`#${id}`}>
                        Cancel
                    </Button>
                    <Button loading={form.processing} onClick={submit}>
                        {submitLabel}
                    </Button>
                </>
            }
        >
            <Field
                label={required ? 'Note to the family' : 'Note to the family (optional)'}
                htmlFor={`${id}-note`}
                error={form.errors.note}
                required={required}
                help="Write it for the family. They will read it exactly as you type it."
            >
                <Textarea
                    id={`${id}-note`}
                    rows={4}
                    value={form.data.note}
                    hasError={Boolean(form.errors.note)}
                    onChange={(event) => form.setData('note', event.target.value)}
                />
            </Field>
        </Modal>
    );
}
