import { useState } from 'react';
import { AccordionItem, Badge, formatPeso } from '@/components/ui';
import type { PlanTerm } from '../Payments/types';

/**
 * One payment of the plan, drawn the way the cashier's screen draws it,
 * with nothing to tick. Closed, it says when it is due and what is left on
 * it. Open, it shows the fee items it is made of, the paid ones struck
 * through. A paid one is drawn plain.
 */
export function TermRow({ term }: { term: PlanTerm }) {
    const [open, setOpen] = useState(false);
    const paid = term.paid >= term.amount;

    return (
        <AccordionItem
            id={`student-term-${term.key.replace(':', '-')}`}
            open={open}
            onToggle={() => setOpen(!open)}
            toggleLabel={`${open ? 'Hide' : 'Show'} what makes up ${term.name}`}
            quiet={paid}
            header={
                <div className="flex items-start justify-between gap-3">
                    <span>
                        <span className="text-foreground block">{term.name}</span>
                        <span className="text-muted-foreground flex flex-wrap items-center gap-x-2 gap-y-1 text-xs">
                            <span>Due {term.dueOn}</span>
                            {!paid && term.paid > 0 && <Badge tone="inverse">Partially paid</Badge>}
                            {term.overdue && <Badge tone="error">Overdue</Badge>}
                        </span>
                    </span>
                    {paid ? (
                        <Badge tone="success">Paid</Badge>
                    ) : (
                        <span className="text-foreground text-base font-bold tabular-nums">
                            {formatPeso(term.amount - term.paid)} left
                        </span>
                    )}
                </div>
            }
        >
            <ul className="divide-card-divider divide-y">
                {term.items.map((item) => (
                    <TermPart key={item.id} item={item} />
                ))}
            </ul>
        </AccordionItem>
    );
}

/**
 * One fee item's share of the payment: struck through once paid in full. An
 * extra charge says its own due date, since each falls due on its own.
 */
function TermPart({ item }: { item: PlanTerm['items'][number] }) {
    const settled = item.paid >= item.amount;
    const note = settled ? 'Paid' : item.paid > 0 ? `${formatPeso(item.paid)} paid` : null;

    return (
        <li className="flex items-start justify-between gap-3 py-3 text-sm">
            <span className={settled ? 'text-muted-foreground' : 'text-foreground'}>
                <span className={`block ${settled ? 'line-through' : ''}`}>{item.feeItem}</span>
                {item.dueOn && <span className="text-muted-foreground block text-xs">Due {item.dueOn}</span>}
                {note && <span className="text-muted-foreground block text-xs">{note}</span>}
            </span>
            <span className={`tabular-nums ${settled ? 'text-muted-foreground line-through' : 'text-foreground'}`}>
                {formatPeso(item.amount)}
            </span>
        </li>
    );
}
