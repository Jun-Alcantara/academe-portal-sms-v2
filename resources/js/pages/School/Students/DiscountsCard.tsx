import { Card } from '@/components/ui';
import { GiveDiscountForm } from './GiveDiscountForm';
import { RemoveStudentDiscount } from './RemoveStudentDiscount';
import type { YearRecord } from './types';

/**
 * The discounts given for the year: the ones held, with who gave them, and
 * the ones since removed, kept for the record. Staff with Give discounts can
 * give and remove them here.
 */
export function DiscountsCard({ record, canGive }: { record: YearRecord; canGive: boolean }) {
    const held = record.discounts.filter((discount) => discount.removedOn === null);
    const removed = record.discounts.filter((discount) => discount.removedOn !== null);

    return (
        <Card title="Discounts">
            {held.length === 0 && (
                <p className="text-muted-foreground text-sm">No discounts this year.</p>
            )}

            <ul className="space-y-3">
                {held.map((discount) => (
                    <li key={discount.id} className="flex items-start justify-between gap-3">
                        <div className="min-w-0 text-sm">
                            <p className="text-foreground font-medium">{discount.name}</p>
                            <p className="text-muted-foreground text-xs">
                                Given by {discount.givenBy} on {discount.givenOn}
                            </p>
                        </div>
                        {discount.removeUrl && <RemoveStudentDiscount discount={discount} />}
                    </li>
                ))}
            </ul>

            {removed.length > 0 && (
                <ul className="border-card-divider mt-4 space-y-2 border-t pt-3">
                    {removed.map((discount) => (
                        <li key={discount.id} className="text-muted-foreground text-xs">
                            <span className="line-through">{discount.name}</span> removed by{' '}
                            {discount.removedBy} on {discount.removedOn}
                        </li>
                    ))}
                </ul>
            )}

            {canGive && record.discountChoices.length > 0 && (
                <GiveDiscountForm
                    recordId={record.id}
                    choices={record.discountChoices}
                    submitUrl={record.giveDiscountUrl}
                />
            )}
        </Card>
    );
}
