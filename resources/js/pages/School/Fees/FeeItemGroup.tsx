import { Badge } from '@/components/ui';
import { formatPeso } from '@/components/ui';
import type { FeeItemRow } from './types';

/**
 * One group's fee items, A to Z.
 *
 * Not arranged by hand. A hand-picked order is worth having in a list of
 * three and worthless in a list of two hundred: nobody can hold it, and
 * nobody else can tell it was chosen. Being able to find one is what
 * matters at that length, which is the group headings and the search box.
 */
export function FeeItemGroup({
    title,
    rows,
    selectedKey,
    isDirty,
    hasError,
    onSelect,
}: {
    title: string;
    rows: FeeItemRow[];
    selectedKey: string | null;
    isDirty: (row: FeeItemRow) => boolean;
    hasError: (row: FeeItemRow) => boolean;
    onSelect: (key: string) => void;
}) {
    /* The heading is written like a heading (dark, bold, with how many sit
       under it) and the items hang off a line beneath it, so the eye reads
       a group and its contents, not a column of text in two greys. */
    return (
        <div className="py-3 first:pt-0 last:pb-0">
            <p className="flex items-center justify-between gap-2 px-2">
                <span className="text-special-label truncate text-[0.8125rem] font-semibold">
                    {title}
                </span>
                <span className="bg-special-label/15 text-special-label shrink-0 rounded-full px-2 text-xs font-medium tabular-nums">
                    {rows.length}
                </span>
            </p>

            <ul className="border-special-label/30 ms-2 mt-1.5 space-y-0.5 border-s-2 ps-2" aria-label={title}>
                {rows.map((row) => (
                    <li key={row.key}>
                        <FeeItemSummary
                            row={row}
                            dirty={isDirty(row)}
                            refused={hasError(row)}
                            selected={row.key === selectedKey}
                            onSelect={() => onSelect(row.key)}
                        />
                    </li>
                ))}
            </ul>
        </div>
    );
}

/**
 * One row of the list. A button, not a heading: picking it is the only
 * thing it does, and whichever is picked fills the panel beside it.
 *
 * The name gets a line to itself. Anything sharing that line squeezes it,
 * and a fee item called "Identification Card" truncated to
 * "Identification …" is a list you cannot read.
 */
function FeeItemSummary({
    row,
    dirty,
    refused,
    selected,
    onSelect,
}: {
    row: FeeItemRow;
    dirty: boolean;
    /** The last save complained about this one. */
    refused: boolean;
    selected: boolean;
    onSelect: () => void;
}) {
    return (
        <button
            type="button"
            onClick={onSelect}
            aria-current={selected ? 'true' : undefined}
            className={[
                'focus-visible:ring-ring block w-full rounded-lg px-2 py-1.5 text-start transition-colors',
                'focus-visible:ring-2 focus-visible:outline-none',
                selected ? 'bg-primary/20 font-semibold' : 'hover:bg-muted-hover',
            ].join(' ')}
        >
            <span className="text-foreground block truncate text-sm">{row.name}</span>
            <span className="text-muted-foreground block truncate text-xs">{summarise(row)}</span>

            {/* One Save writes every changed item at once, and most of them
                are off screen while it does. So the list is where an item
                says it is waiting, or was refused. On its own line, because
                a badge beside a name is a name nobody can read. */}
            {(refused || dirty) && (
                <span className="mt-1 block">
                    {refused ? (
                        <Badge tone="error">Needs fixing</Badge>
                    ) : (
                        <Badge tone="warning">Not saved</Badge>
                    )}
                </span>
            )}
        </button>
    );
}

/** The one line under the name: what is worth knowing without opening it. */
function summarise(row: FeeItemRow): string {
    const parts: string[] = [];

    if (row.options.length > 0) {
        const prices = row.options.map((option) => option.priceCentavos);
        const low = Math.min(...prices);
        const high = Math.max(...prices);
        const count = `${row.options.length} ${row.options.length === 1 ? 'option' : 'options'}`;

        parts.push(
            low === high
                ? `${count}, ${formatPeso(low)}`
                : `${count}, ${formatPeso(low)}–${formatPeso(high)}`,
        );
    } else if (row.basePriceCentavos !== null) {
        parts.push(formatPeso(row.basePriceCentavos));
    }

    return parts.length === 0 ? 'No options' : parts.join(' · ');
}
