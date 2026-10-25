import { AmountList, Card, formatPeso } from '@/components/ui';
import type { ChargeLine } from './types';

/**
 * What the student owes this year: each fee item at its price, less what
 * each discount took, and the total. Added up from the rows on every render.
 */
export function FeesCard({ charges }: { charges: ChargeLine[] }) {
    const total = charges.reduce((sum, charge) => sum + charge.owed, 0);

    return (
        <Card title="Fees">
            <AmountList
                lines={charges.map((charge) => ({
                    key: charge.id,
                    label: charge.label,
                    note: note(charge),
                    amount: formatPeso(charge.owed),
                }))}
                total={{ label: 'Total', amount: formatPeso(total) }}
                empty="Nothing is charged for this grade level on this plan."
            />
        </Card>
    );
}

/** "₱20,000.00 less Scholar ₱10,000.00", and whether it is due at enrollment. */
function note(charge: ChargeLine): string | undefined {
    const parts: string[] = [];

    if (charge.discounts.length > 0) {
        const off = charge.discounts
            .map((discount) => `${discount.name} ${formatPeso(discount.amount)}`)
            .join(', ');

        parts.push(`${formatPeso(charge.price)} less ${off}`);
    }

    if (charge.dueAtEnrollment) {
        parts.push('Due at enrollment');
    }

    return parts.length > 0 ? parts.join(' · ') : undefined;
}
