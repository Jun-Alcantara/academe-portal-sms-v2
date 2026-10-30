import { useState } from 'react';
import { Switch } from '@/components/ui';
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
    chosenTerms,
    onChooseTerm,
    onSet,
    errorFor,
}: {
    plans: PlanYear[];
    items: OpenItem[];
    lines: LineDraft[];
    chosenTerms: string[];
    onChooseTerm: (key: string, chosen: boolean) => void;
    onSet: (itemId: number, changes: Partial<LineDraft>) => void;
    errorFor: (itemId: number) => string | undefined;
}) {
    const [showPaid, setShowPaid] = useState(true);
    const anyPaid = plans.some((plan) => plan.terms.some((term) => term.paid >= term.amount));

    return (
        <div className="space-y-5">
            {anyPaid && (
                <Switch
                    id="show-paid-terms"
                    label="Show paid terms"
                    checked={showPaid}
                    onChange={(event) => setShowPaid(event.target.checked)}
                />
            )}

            {plans.map((plan) => (
                <section key={plan.key} aria-label={plan.title}>
                    <h4 className="text-muted-foreground border-border border-b pb-2 text-xs font-semibold tracking-wide uppercase">
                        {plan.title}
                    </h4>
                    <ul className="divide-card-divider divide-y">
                        {plan.terms
                            .filter((term) => showPaid || term.paid < term.amount)
                            .map((term) => (
                                <PlanTermRow
                                    key={term.key}
                                    term={term}
                                    items={items.filter((item) => item.termKey === term.key)}
                                    lines={lines}
                                    chosen={chosenTerms.includes(term.key)}
                                    onChoose={(chosen) => onChooseTerm(term.key, chosen)}
                                    onSet={onSet}
                                    errorFor={errorFor}
                                />
                            ))}
                    </ul>
                </section>
            ))}
        </div>
    );
}
