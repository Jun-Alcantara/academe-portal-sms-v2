import { Badge, Checkbox, MoneyInput, formatPeso } from '@/components/ui';
import type { LineDraft, OpenItem } from './types';

/**
 * One item owed: a tick for whether this payment goes to it, and how much.
 * Ticking puts all that is left on it; the amount can then be changed.
 */
export function OwedRow({
    id,
    item,
    label,
    showDue,
    line,
    error,
    onSet,
}: {
    /** For the tick box, so its label ticks it too. Unique per view: both views are on the page. */
    id: string;
    item: OpenItem;
    label: string;
    /** Whether the row says when it is due, because its heading does not. */
    showDue: boolean;
    line: LineDraft | undefined;
    error: string | undefined;
    onSet: (changes: Partial<LineDraft>) => void;
}) {
    return (
        <li className="py-3">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <Checkbox
                    id={id}
                    label={label}
                    help={<RowNote item={item} showDue={showDue} />}
                    checked={line?.ticked ?? false}
                    onChange={(event) =>
                        onSet({ ticked: event.target.checked, amount: event.target.checked ? item.left : 0 })
                    }
                />
                <div className="w-36 shrink-0">
                    <MoneyInput
                        aria-label={`Amount for ${item.label}`}
                        valueCentavos={line?.ticked ? line.amount : null}
                        disabled={!line?.ticked}
                        hasError={Boolean(error)}
                        onChange={(amount) => onSet({ amount })}
                    />
                </div>
            </div>
            {error && <p className="text-destructive mt-1 text-xs">{error}</p>}
        </li>
    );
}

function RowNote({ item, showDue }: { item: OpenItem; showDue: boolean }) {
    return (
        <span className="flex flex-wrap items-center gap-x-2 gap-y-1">
            <span>
                {showDue && <>Due {item.dueOn} &middot; </>}
                {formatPeso(item.left)} left
            </span>
            {showDue && item.overdue && <Badge tone="error">Overdue</Badge>}
        </span>
    );
}
