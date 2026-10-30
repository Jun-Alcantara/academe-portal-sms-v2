import { Accordion } from '@/components/ui';
import { GroupRow } from './GroupRow';
import { isPaid, termGroups } from './owedGroups';
import type { LineDraft, OpenItem, PlanYear } from './types';

/**
 * What is owed laid out the way the family pays it: each school year's
 * plan, its fees due at enrollment first, then each of its payments in
 * order. Paid ones stay in place so the plan shows whole, unless the
 * cashier switches them off.
 */
export function PlanView({
    plans,
    owed,
    lines,
    showPaid,
    onTick,
    onSet,
    errorFor,
}: {
    plans: PlanYear[];
    owed: Map<number, OpenItem>;
    lines: LineDraft[];
    showPaid: boolean;
    onTick: (itemIds: number[], ticked: boolean) => void;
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
                        {termGroups(plan)
                            .filter((group) => showPaid || !isPaid(group))
                            .map((group) => (
                                <GroupRow
                                    key={group.key}
                                    idPrefix="term"
                                    group={group}
                                    owed={owed}
                                    lines={lines}
                                    onTick={onTick}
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
