import { Card } from '@/components/ui';
import { ExtraChargeItem } from './ExtraChargeItem';
import type { ExtraChargeRow } from './types';

/** Every extra charge the student has had, every school year, newest first. */
export function ExtraChargeList({
    charges,
    onRemove,
}: {
    charges: ExtraChargeRow[];
    onRemove: (charge: ExtraChargeRow) => void;
}) {
    return (
        <Card title="Extra charges">
            {charges.length === 0 ? (
                <p className="text-muted-foreground text-sm">No extra charges yet.</p>
            ) : (
                <ul className="divide-card-divider -my-3 divide-y">
                    {charges.map((charge) => (
                        <ExtraChargeItem
                            key={charge.id}
                            charge={charge}
                            showYear
                            onRemove={onRemove}
                        />
                    ))}
                </ul>
            )}
        </Card>
    );
}
