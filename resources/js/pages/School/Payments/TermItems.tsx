import { formatPeso } from '@/components/ui';
import { OwedRow } from './OwedRow';
import type { LineDraft, OpenItem, PlanTerm } from './types';

/**
 * The fee items that make up one payment of the plan, in the order the
 * server gives. One still owed has its tick and amount; one already paid in
 * full stays in its place, struck through, so the whole payment shows.
 *
 * Indented to sit under the payment's name, past its tick box.
 */
export function TermItems({
    term,
    items,
    lines,
    onSet,
    errorFor,
}: {
    term: PlanTerm;
    /** Its fee items still owed. */
    items: OpenItem[];
    lines: LineDraft[];
    onSet: (itemId: number, changes: Partial<LineDraft>) => void;
    errorFor: (itemId: number) => string | undefined;
}) {
    const owed = new Map(items.map((item) => [item.id, item]));

    return (
        <ul className="divide-card-divider ms-6.5 divide-y">
            {term.items.map((part) => {
                const item = owed.get(part.id);

                return item ? (
                    <OwedRow
                        key={part.id}
                        id={`term-item-${item.id}`}
                        item={item}
                        label={item.feeItem}
                        showDue={false}
                        line={lines.find((line) => line.id === item.id)}
                        error={errorFor(item.id)}
                        onSet={(changes) => onSet(item.id, changes)}
                    />
                ) : (
                    <PaidRow key={part.id} name={part.feeItem} amount={part.amount} />
                );
            })}
        </ul>
    );
}

/** A fee item already paid in full: nothing to tick, struck through. */
function PaidRow({ name, amount }: { name: string; amount: number }) {
    return (
        <li className="text-muted-foreground flex items-start justify-between gap-3 py-3 ps-6.5 text-sm">
            <span>
                <span className="block line-through">{name}</span>
                <span className="block text-xs">Paid</span>
            </span>
            <span className="tabular-nums line-through">{formatPeso(amount)}</span>
        </li>
    );
}
