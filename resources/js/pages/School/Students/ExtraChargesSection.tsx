import { ButtonLink } from '@/components/ui';
import { ExtraChargeItem } from '../Payments/Charges/ExtraChargeItem';
import type { YearRecord } from './types';

/**
 * The year's extra charges, read-only: what each is, what is owed and when,
 * and the original price and reason where staff changed it. Removed ones
 * stay, struck through. Staff with Add charges get a link to the screen
 * where charges are added and removed. Sits under its heading on the Fees tab.
 */
export function ExtraChargesSection({ record }: { record: YearRecord }) {
    return (
        <div>
            {record.extraCharges.length === 0 ? (
                <p className="text-muted-foreground text-sm">No extra charges this year.</p>
            ) : (
                <ul className="divide-card-divider -my-3 divide-y">
                    {record.extraCharges.map((charge) => (
                        <ExtraChargeItem key={charge.id} charge={charge} />
                    ))}
                </ul>
            )}

            {record.chargesUrl && (
                // Pulled out by the button's own padding, so its text starts on the list's edge.
                <div className="-ms-2.5 mt-4">
                    <ButtonLink href={record.chargesUrl} variant="ghost-primary" size="sm">
                        Manage extra charges
                    </ButtonLink>
                </div>
            )}
        </div>
    );
}
