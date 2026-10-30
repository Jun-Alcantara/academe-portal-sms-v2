import { Accordion } from '@/components/ui';
import { GroupRow } from './GroupRow';
import { feeItemGroups, isPaid } from './owedGroups';
import type { LineDraft, OpenItem, PlanYear } from './types';

/**
 * What is owed under each fee item, the same way the Terms view lays out
 * the plan: each fee item a line of its own with what is left on it, its
 * payments underneath when opened. Paid ones stay in place, unless the
 * cashier switches them off.
 */
export function FeeItemView({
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
        <Accordion label="Fee items">
            {feeItemGroups(plans)
                .filter((group) => showPaid || !isPaid(group))
                .map((group) => (
                    <GroupRow
                        key={group.key}
                        idPrefix="fee-item"
                        group={group}
                        owed={owed}
                        lines={lines}
                        onTick={onTick}
                        onSet={onSet}
                        errorFor={errorFor}
                    />
                ))}
        </Accordion>
    );
}
