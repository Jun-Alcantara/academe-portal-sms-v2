import { useState } from 'react';
import { Badge, Checkbox, formatPeso } from '@/components/ui';
import { OwedRow } from './OwedRow';
import type { LineDraft, OpenItem, PlanTerm } from './types';

/**
 * One payment of the plan, closed to a line: when it is due, what is left
 * on it and what this payment puts on it. Opened, it shows the fee items
 * that make it up, each with its own tick and amount.
 *
 * Its tick is ticked while every one of its items is. Ticking it ticks them
 * all; unticking it unticks them all.
 *
 * A paid one only says so: nothing is left to tick or open. One the server
 * found a problem in opens by itself, so the message is never hidden.
 */
export function PlanTermRow({
    term,
    items,
    lines,
    onTick,
    onSet,
    errorFor,
}: {
    term: PlanTerm;
    /** Its fee items still owed. */
    items: OpenItem[];
    lines: LineDraft[];
    onTick: (ticked: boolean) => void;
    onSet: (itemId: number, changes: Partial<LineDraft>) => void;
    errorFor: (itemId: number) => string | undefined;
}) {
    const [open, setOpen] = useState(false);
    const left = term.amount - term.paid;
    const own = items.map((item) => lines.find((line) => line.id === item.id));
    const paying = own.reduce((sum, line) => sum + (line?.ticked ? line.amount : 0), 0);
    const ticked = own.length > 0 && own.every((line) => line?.ticked);
    const shown = open || items.some((item) => errorFor(item.id));
    const panelId = `term-${term.key}-items`;

    if (left <= 0) {
        return (
            <li className="flex items-start justify-between gap-3 py-3 ps-6.5">
                <span>
                    <span className="text-foreground block">{term.name}</span>
                    <span className="text-muted-foreground block text-xs">Due {term.dueOn}</span>
                </span>
                <Badge tone="success">Paid</Badge>
            </li>
        );
    }

    return (
        <li className="py-3">
            <div className="flex items-start gap-3">
                <div className="min-w-0 flex-1">
                    <Checkbox
                        id={`term-${term.key}`}
                        label={term.name}
                        help={<TermNote term={term} />}
                        checked={ticked}
                        onChange={(event) => onTick(event.target.checked)}
                    />
                </div>
                <div className="text-end tabular-nums">
                    <span className="text-foreground block">{formatPeso(left)} left</span>
                    {paying > 0 && <span className="text-primary block text-xs">Paying {formatPeso(paying)}</span>}
                </div>
                <button
                    type="button"
                    onClick={() => setOpen(!shown)}
                    aria-expanded={shown}
                    aria-controls={panelId}
                    aria-label={`${shown ? 'Hide' : 'Show'} the fee items in ${term.name}`}
                    className="text-muted-foreground hover:text-foreground focus-visible:outline-primary -m-1 shrink-0 rounded-md p-1 focus-visible:outline-2"
                >
                    <svg
                        className={`size-4 transition-transform ${shown ? 'rotate-180' : ''}`}
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="2"
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        aria-hidden="true"
                    >
                        <path d="M6 9l6 6 6-6" />
                    </svg>
                </button>
            </div>

            {shown && (
                <ul id={panelId} className="divide-card-divider border-border ms-6.5 mt-2 divide-y border-s ps-4">
                    {items.map((item) => (
                        <OwedRow
                            key={item.id}
                            id={`term-item-${item.id}`}
                            item={item}
                            label={item.feeItem}
                            showDue={false}
                            line={lines.find((line) => line.id === item.id)}
                            error={errorFor(item.id)}
                            onSet={(changes) => onSet(item.id, changes)}
                        />
                    ))}
                </ul>
            )}
        </li>
    );
}

function TermNote({ term }: { term: PlanTerm }) {
    return (
        <span className="flex flex-wrap items-center gap-x-2 gap-y-1">
            <span>Due {term.dueOn}</span>
            {term.paid > 0 && <Badge tone="warning">Partially paid</Badge>}
            {term.overdue && <Badge tone="error">Overdue</Badge>}
        </span>
    );
}
