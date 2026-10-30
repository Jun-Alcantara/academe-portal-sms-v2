import { Accordion, formatPeso } from '@/components/ui';
import type { PlanYear } from '../Payments/types';
import { TermRow } from './TermRow';

/**
 * One school year's plan as the cashier's screen shows it: anything due at
 * enrollment first, then each payment in order, each opening to the fee
 * items it is made of. Paid ones stay in place so the plan shows whole.
 * Under them, what is still left to pay on the year.
 */
export function PaymentTerms({ plan }: { plan: PlanYear | undefined }) {
    if (!plan || plan.terms.length === 0) {
        return <p className="text-muted-foreground text-sm">No payments to make.</p>;
    }

    const left = plan.terms.reduce((sum, term) => sum + Math.max(term.amount - term.paid, 0), 0);

    return (
        <>
            <Accordion label={plan.title}>
                {plan.terms.map((term) => (
                    <TermRow key={term.key} term={term} />
                ))}
            </Accordion>

            <div className="border-border mt-4 flex items-baseline justify-between gap-3 border-t pt-4 text-base font-semibold">
                <span className="text-foreground">Balance</span>
                <span className="text-foreground tabular-nums">{formatPeso(left)}</span>
            </div>
        </>
    );
}
