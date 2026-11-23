import { useState } from 'react';
import { Card, Select, Switch, formatPeso } from '@/components/ui';
import { CollectTip } from './CollectTip';
import { FeeItemView } from './FeeItemView';
import { feeItemGroups, isPaid, termGroups } from './owedGroups';
import { PlanView } from './PlanView';
import type { LineDraft, OpenItem, PlanYear } from './types';

type OwedView = 'terms' | 'feeItem';

const VIEWS: { value: OwedView; label: string }[] = [
    { value: 'terms', label: 'Terms' },
    { value: 'feeItem', label: 'Fee item' },
];

/**
 * Everything the student still owes, each with what this payment puts
 * towards it, laid out by the plan's terms or by fee item. Both views show
 * the same split, so switching between them changes nothing.
 *
 * Both lay their groups out the same way, and in both the paid ones can be
 * switched off. Under either, what the student owes in all.
 */
export function OwedItems({
    plans,
    items,
    balance,
    lines,
    onChange,
    onTick,
    errorFor,
}: {
    plans: PlanYear[];
    items: OpenItem[];
    /** What the student owes across every year, in centavos. */
    balance: number;
    lines: LineDraft[];
    onChange: (lines: LineDraft[]) => void;
    /** Ticks or unticks every item of one group. */
    onTick: (itemIds: number[], ticked: boolean) => void;
    /** What the server said about the line for this item, if anything. */
    errorFor: (itemId: number) => string | undefined;
}) {
    const [view, setView] = useState<OwedView>('terms');
    const [showPaid, setShowPaid] = useState(true);
    const owed = new Map(items.map((item) => [item.id, item]));
    const groups = view === 'terms' ? plans.flatMap(termGroups) : feeItemGroups(plans);
    const anyPaid = groups.some(isPaid);

    const set = (id: number, changes: Partial<LineDraft>) =>
        onChange(lines.map((line) => (line.id === id ? { ...line, ...changes } : line)));
    const shared = { plans, owed, lines, showPaid, onTick, onSet: set, errorFor };

    return (
        <Card>
            <div className="border-border mb-4 flex flex-wrap items-center justify-between gap-3 border-b pb-4">
                <div className="flex items-center gap-2">
                    <label htmlFor="owed-view" className="text-foreground shrink-0">
                        View by
                    </label>
                    <div className="w-36">
                        <Select
                            id="owed-view"
                            value={view}
                            options={VIEWS}
                            onChange={(event) => setView(event.target.value as OwedView)}
                        />
                    </div>
                </div>

                {anyPaid && (
                    <Switch
                        id="show-paid"
                        label={view === 'terms' ? 'Show paid terms' : 'Show paid fee items'}
                        checked={showPaid}
                        onChange={(event) => setShowPaid(event.target.checked)}
                    />
                )}
            </div>

            {items.length > 0 && <CollectTip view={view} />}

            {view === 'terms' ? <PlanView {...shared} /> : <FeeItemView {...shared} />}

            <div className="border-border mt-4 flex items-baseline justify-between gap-3 border-t pt-4 text-base font-semibold">
                <span className="text-foreground">Total balance</span>
                <span className="text-foreground tabular-nums">{formatPeso(balance)}</span>
            </div>
        </Card>
    );
}
