import { formatPeso } from '@/components/ui';
import type { OwedPart } from './owedGroups';
import { OwedRow } from './OwedRow';
import type { LineDraft, OpenItem } from './types';

/**
 * What one group is made of, in order. A part still owed has its tick and
 * amount; one paid in full stays in its place, struck through, so the whole
 * group shows.
 *
 * Indented to sit under the group's name, past its tick box.
 */
export function GroupParts({
    idPrefix,
    parts,
    owed,
    lines,
    onSet,
    errorFor,
}: {
    idPrefix: string;
    parts: OwedPart[];
    /** Every item still owed, by id. */
    owed: Map<number, OpenItem>;
    lines: LineDraft[];
    onSet: (itemId: number, changes: Partial<LineDraft>) => void;
    errorFor: (itemId: number) => string | undefined;
}) {
    return (
        <ul className="divide-card-divider ms-6.5 divide-y">
            {parts.map((part) => {
                const item = owed.get(part.id);

                return item ? (
                    <OwedRow
                        key={part.id}
                        id={`${idPrefix}-item-${item.id}`}
                        item={item}
                        label={part.label}
                        showDue={part.dueOn !== null}
                        line={lines.find((line) => line.id === item.id)}
                        error={errorFor(item.id)}
                        onSet={(changes) => onSet(item.id, changes)}
                    />
                ) : (
                    <PaidRow key={part.id} part={part} />
                );
            })}
        </ul>
    );
}

/** A part already paid in full: nothing to tick, struck through. */
function PaidRow({ part }: { part: OwedPart }) {
    return (
        <li className="text-muted-foreground flex items-start justify-between gap-3 py-3 ps-6.5 text-sm">
            <span>
                <span className="block line-through">{part.label}</span>
                <span className="block text-xs">{part.dueOn ? `Due ${part.dueOn} · Paid` : 'Paid'}</span>
            </span>
            <span className="tabular-nums line-through">{formatPeso(part.amount)}</span>
        </li>
    );
}
