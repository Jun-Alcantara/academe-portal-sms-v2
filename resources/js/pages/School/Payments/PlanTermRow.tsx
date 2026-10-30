import { useState } from 'react';
import { AccordionItem, Badge, Checkbox, formatPeso } from '@/components/ui';
import { TermItems } from './TermItems';
import type { LineDraft, OpenItem, PlanTerm } from './types';

/**
 * One payment of the plan, as an accordion item. Closed, it says when it is
 * due, what is left on it and what this payment puts on it. Open, it shows
 * the fee items that make it up, each with its own tick and amount.
 *
 * Its tick is ticked while every one of its items is. Ticking it ticks them
 * all and opens it, so the cashier sees what was filled; unticking it
 * unticks them all.
 *
 * A paid one is drawn plain with nothing to tick, but still opens to show
 * its fee items struck through. One the server found a problem in opens by
 * itself, so the message is never hidden.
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
    const id = `term-${term.key.replace(':', '-')}`;
    const list = <TermItems term={term} items={items} lines={lines} onSet={onSet} errorFor={errorFor} />;

    if (left <= 0) {
        return (
            <AccordionItem
                id={id}
                open={open}
                onToggle={() => setOpen(!open)}
                toggleLabel={`${open ? 'Hide' : 'Show'} the fee items in ${term.name}`}
                quiet
                header={
                    <div className="flex items-start justify-between gap-3 ps-6.5">
                        <span>
                            <span className="text-foreground block">{term.name}</span>
                            <span className="text-muted-foreground block text-xs">Due {term.dueOn}</span>
                        </span>
                        <Badge tone="success">Paid</Badge>
                    </div>
                }
            >
                {list}
            </AccordionItem>
        );
    }

    const tick = (checked: boolean) => {
        onTick(checked);

        if (checked) {
            setOpen(true);
        }
    };

    return (
        <AccordionItem
            id={id}
            open={shown}
            onToggle={() => setOpen(!shown)}
            toggleLabel={`${shown ? 'Hide' : 'Show'} the fee items in ${term.name}`}
            header={
                <div className="flex items-start gap-3">
                    <div className="min-w-0 flex-1">
                        <Checkbox
                            id={`${id}-tick`}
                            label={term.name}
                            help={<TermNote term={term} />}
                            checked={ticked}
                            onChange={(event) => tick(event.target.checked)}
                        />
                    </div>
                    <div className="text-end tabular-nums">
                        <span className="text-foreground block text-base font-bold">{formatPeso(left)} left</span>
                        {paying > 0 && <span className="text-primary block text-xs">Paying {formatPeso(paying)}</span>}
                    </div>
                </div>
            }
        >
            {list}
        </AccordionItem>
    );
}

function TermNote({ term }: { term: PlanTerm }) {
    return (
        <span className="flex flex-wrap items-center gap-x-2 gap-y-1">
            <span>Due {term.dueOn}</span>
            {term.paid > 0 && <Badge tone="inverse">Partially paid</Badge>}
            {term.overdue && <Badge tone="error">Overdue</Badge>}
        </span>
    );
}
