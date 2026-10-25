import { Button, Modal, usePrelineInit } from '@/components/ui';
import type { DiscountRow } from './discountTypes';

const MODAL = 'remove-discount';

/**
 * Taking a discount off the list.
 *
 * One never saved goes straight away: nothing can hold it. A saved one asks
 * first, because removing a discount type takes it away from every student
 * who holds it (settled on SV-012, the same rule as roles). Either way it
 * only leaves the list here; the Save button is what makes it so.
 */
export function RemoveDiscount({ row, onConfirm }: { row: DiscountRow; onConfirm: () => void }) {
    // A fresh modal each time the panel is keyed to another discount.
    usePrelineInit([row.key]);

    if (row.id === null) {
        return (
            <Button type="button" variant="ghost-destructive" size="sm" onClick={onConfirm}>
                Remove this discount
            </Button>
        );
    }

    return (
        <>
            <Button
                type="button"
                variant="ghost-destructive"
                size="sm"
                data-hs-overlay={`#${MODAL}`}
            >
                Remove this discount
            </Button>

            <Modal
                id={MODAL}
                title={`Remove ${row.name.trim() === '' ? 'this discount' : row.name}?`}
                description="Any student who holds it will lose it, and what they owe goes back up by that amount. It is removed when you save."
                footer={
                    <>
                        <Button variant="secondary" data-hs-overlay={`#${MODAL}`}>
                            Cancel
                        </Button>
                        <Button
                            variant="destructive"
                            data-hs-overlay={`#${MODAL}`}
                            onClick={onConfirm}
                        >
                            Remove discount
                        </Button>
                    </>
                }
            />
        </>
    );
}
