import { Badge, Button, formatPeso } from '@/components/ui';
import type { ExtraChargeRow } from './types';

/**
 * One extra charge: what it is, what is owed for it and when, and who added
 * it. The original price and the reason sit under it when staff changed the
 * amount. A removed one is struck through, with who removed it and why.
 *
 * Shared by the charge screen and the student page; only the charge screen
 * passes `onRemove`, and only a charge that may be removed shows the button.
 */
export function ExtraChargeItem({
    charge,
    showYear = false,
    onRemove,
}: {
    charge: ExtraChargeRow;
    /** For a list that runs across school years. */
    showYear?: boolean;
    onRemove?: (charge: ExtraChargeRow) => void;
}) {
    const struck = charge.removed ? 'text-muted-foreground line-through' : 'text-foreground';

    return (
        <li className="flex items-start justify-between gap-3 py-3 text-sm">
            <div className="min-w-0 space-y-0.5">
                <p className="flex flex-wrap items-center gap-2">
                    <span className={`font-medium ${struck}`}>{charge.label}</span>
                    {charge.removed && <Badge tone="error">Removed</Badge>}
                    {!charge.removed && charge.paid > 0 && (
                        <Badge tone={charge.paid >= charge.amount ? 'success' : 'neutral'}>
                            {charge.paid >= charge.amount
                                ? 'Paid'
                                : `${formatPeso(charge.paid)} paid`}
                        </Badge>
                    )}
                </p>
                <p className="text-muted-foreground text-xs">
                    {showYear && <>{charge.schoolYear} &middot; </>}
                    Due {charge.dueOn} &middot; Added by {charge.addedBy} on {charge.addedOn}
                </p>
                {charge.original !== null && (
                    <p className="text-muted-foreground text-xs">
                        Original {formatPeso(charge.original)}
                        {charge.reason && <>: {charge.reason}</>}
                    </p>
                )}
                {charge.bulkCharge && (
                    <p className="text-muted-foreground text-xs">
                        From bulk charge: {charge.bulkCharge}
                    </p>
                )}
                {charge.removed && (
                    <p className="border-destructive text-muted-foreground mt-1 border-s-2 ps-2 text-xs">
                        Removed by {charge.removed.by} on {charge.removed.on}:{' '}
                        {charge.removed.reason}
                    </p>
                )}
            </div>

            <div className="flex shrink-0 flex-col items-end gap-1">
                <span className={`tabular-nums ${struck}`}>{formatPeso(charge.amount)}</span>
                {onRemove && charge.removeUrl && (
                    // Pulled out by the button's own padding, so its text ends on the amount's edge.
                    <div className="-me-2.5">
                        <Button
                            variant="ghost-destructive"
                            size="sm"
                            onClick={() => onRemove(charge)}
                        >
                            Remove
                        </Button>
                    </div>
                )}
            </div>
        </li>
    );
}
