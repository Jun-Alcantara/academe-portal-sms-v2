import { useForm } from '@inertiajs/react';
import { Button, Modal, closeOverlay } from '@/components/ui';
import type { GivenDiscount } from './types';

/**
 * Taking a discount away from a student, after asking.
 *
 * Any other discounts they hold are worked out again in the school's order
 * (settled on SV-028), so nothing more is asked.
 */
export function RemoveStudentDiscount({ discount }: { discount: GivenDiscount }) {
    const id = `remove-student-discount-${discount.id}`;
    const form = useForm({});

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
                description="What it took off goes back onto the student's fees. Any other discounts they have are worked out again, and their payments with them."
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
            />
        </>
    );
}
