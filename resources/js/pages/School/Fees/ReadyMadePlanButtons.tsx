import { Button } from '@/components/ui';
import { PlusIcon } from '../icons';
import { monthlyPlan, quarterlyPlan } from './readyMadePlans';
import type { PaymentPlanRow } from './types';

/**
 * "+ Monthly" and "+ Quarterly" under the list of ways to pay. Each adds
 * that plan already filled in, every payment named and dated for the
 * school year on screen, so the common plans take one click instead of
 * ten rows typed by hand.
 *
 * A button goes away once the school has a plan of that name, whether it
 * came from here or was typed, since a second one would only be a copy.
 */
export function ReadyMadePlanButtons({
    rows,
    startsOn,
    endsOn,
    onAdd,
}: {
    rows: PaymentPlanRow[];
    startsOn: string;
    endsOn: string;
    onAdd: (plan: PaymentPlanRow) => void;
}) {
    const taken = new Set(rows.map((row) => row.name.trim().toLowerCase()));
    const presets = [
        { name: 'Monthly', make: monthlyPlan },
        { name: 'Quarterly', make: quarterlyPlan },
    ].filter((preset) => !taken.has(preset.name.toLowerCase()));

    if (presets.length === 0) {
        return null;
    }

    return (
        <div className="mt-2 flex flex-wrap gap-1">
            {presets.map((preset) => (
                <Button
                    key={preset.name}
                    type="button"
                    variant="ghost-primary"
                    size="sm"
                    onClick={() => onAdd(preset.make(startsOn, endsOn))}
                >
                    <PlusIcon />
                    {preset.name}
                </Button>
            ))}
        </div>
    );
}
