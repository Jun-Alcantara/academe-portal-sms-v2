import { useForm } from '@inertiajs/react';
import { Button, Modal, Radio, closeOverlay } from '@/components/ui';
import type { GivenDiscount } from './types';

/**
 * Taking a discount away from a student, after asking.
 *
 * When another discount they hold comes off the same fee item, staff choose
 * (settled on SV-028): work the others out again in the school's order, or
 * keep the others as they are and give back only what this one took.
 * Otherwise the two are the same, and nothing is asked.
 */
export function RemoveStudentDiscount({ discount }: { discount: GivenDiscount }) {
    const id = `remove-student-discount-${discount.id}`;
    const form = useForm({ work_others_out: true });

    const submit = () =>
        form.post(discount.removeUrl as string, {
            preserveScroll: true,
            onFinish: () => closeOverlay(id),
        });

    return (
        <>
            <Button variant="ghost-destructive" size="sm" data-hs-overlay={`#${id}`}>
                Remove
            </Button>

            <Modal
                id={id}
                title={`Remove ${discount.name}?`}
                description="What it took off goes back onto the student's fees, and their payments are worked out again."
                footer={
                    <>
                        <Button variant="secondary" data-hs-overlay={`#${id}`}>
                            Keep it
                        </Button>
                        <Button variant="destructive" loading={form.processing} onClick={submit}>
                            Remove discount
                        </Button>
                    </>
                }
            >
                {discount.sharesItems && (
                    <fieldset className="space-y-3">
                        <legend className="text-foreground mb-2 text-sm font-medium">
                            The student has another discount on the same fees
                        </legend>
                        <Radio
                            id={`${id}-again`}
                            name={`${id}-others`}
                            label="Work the others out again"
                            help="As if the student had only ever had the others. They may take off more now."
                            checked={form.data.work_others_out}
                            onChange={() => form.setData('work_others_out', true)}
                        />
                        <Radio
                            id={`${id}-keep`}
                            name={`${id}-others`}
                            label="Keep the others as they are"
                            help="Only what this discount took off is given back."
                            checked={!form.data.work_others_out}
                            onChange={() => form.setData('work_others_out', false)}
                        />
                    </fieldset>
                )}
            </Modal>
        </>
    );
}
