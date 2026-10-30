import { Accordion } from '@/components/ui';
import { PlanTermRow } from './PlanTermRow';
import type { LineDraft, OpenItem, PlanYear } from './types';

/**
 * What is owed laid out the way the family pays it: each school year's
 * plan, its fees due at enrollment first, then each of its payments in
 * order. Paid ones stay in place so the plan shows whole, unless the
 * cashier switches them off.
 */
export function PlanView({
    plans,
    items,
    lines,
    showPaid,
    onTickTerm,
    onSet,
    errorFor,
}: {
    plans: PlanYear[];
    items: OpenItem[];
    lines: LineDraft[];
    showPaid: boolean;
    onTickTerm: (key: string, ticked: boolean) => void;
    onSet: (itemId: number, changes: Partial<LineDraft>) => void;
    errorFor: (itemId: number) => string | undefined;
}) {
    return (
        <div className="space-y-5">
            {plans.map((plan) => (
                <section key={plan.key} aria-label={plan.title}>
                    {/* The header names the plan; a heading is needed only to tell two years apart. */}
                    {plans.length > 1 && (
                        <h4 className="text-muted-foreground mb-2 text-xs font-semibold tracking-wide uppercase">
                            {plan.title}
                        </h4>
                    )}
                    <Accordion label={plan.title}>
                        {plan.terms
                            .filter((term) => showPaid || term.paid < term.amount)
                            .map((term) => (
                                <PlanTermRow
                                    key={term.key}
                                    term={term}
                                    items={items.filter((item) => item.termKey === term.key)}
                                    lines={lines}
                                    onTick={(ticked) => onTickTerm(term.key, ticked)}
                                    onSet={onSet}
                                    errorFor={errorFor}
                                />
                            ))}
                    </Accordion>
                </section>
            ))}
        </div>
    );
}
