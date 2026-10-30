import { useState } from 'react';
import { Card, Select, Switch, formatPeso } from '@/components/ui';
import { FeeItemView } from './FeeItemView';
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
 * Paid terms can be switched off in the terms view; the fee item view only
 * ever lists what is still owed. Under either, what the student owes in all.
 */
export function OwedItems({
    plans,
    items,
    balance,
    lines,
    onChange,
    onTickTerm,
    errorFor,
}: {
    plans: PlanYear[];
    items: OpenItem[];
    /** What the student owes across every year, in centavos. */
    balance: number;
    lines: LineDraft[];
    onChange: (lines: LineDraft[]) => void;
    onTickTerm: (key: string, ticked: boolean) => void;
    /** What the server said about the line for this item, if anything. */
    errorFor: (itemId: number) => string | undefined;
}) {
    const [view, setView] = useState<OwedView>('terms');
    const [showPaid, setShowPaid] = useState(true);
    const anyPaid = plans.some((plan) => plan.terms.some((term) => term.paid >= term.amount));

    const set = (id: number, changes: Partial<LineDraft>) =>
        onChange(lines.map((line) => (line.id === id ? { ...line, ...changes } : line)));

    return (
        <Card>
            <div className="border-border mb-4 flex flex-wrap items-center justify-between gap-3 border-b pb-4">
                <div className="flex items-center gap-2">
                    <label htmlFor="owed-view" className="text-muted-foreground shrink-0">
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

                {view === 'terms' && anyPaid && (
                    <Switch
                        id="show-paid-terms"
                        label="Show paid terms"
                        checked={showPaid}
                        onChange={(event) => setShowPaid(event.target.checked)}
                    />
                )}
            </div>

            {view === 'terms' ? (
                <PlanView
                    plans={plans}
                    items={items}
                    lines={lines}
                    showPaid={showPaid}
                    onTickTerm={onTickTerm}
                    onSet={set}
                    errorFor={errorFor}
                />
            ) : (
                <FeeItemView items={items} lines={lines} onSet={set} errorFor={errorFor} />
            )}

            <div className="border-border mt-4 flex items-baseline justify-between gap-3 border-t pt-4 text-base font-semibold">
                <span className="text-foreground">Total balance</span>
                <span className="text-foreground tabular-nums">{formatPeso(balance)}</span>
            </div>
        </Card>
    );
}
