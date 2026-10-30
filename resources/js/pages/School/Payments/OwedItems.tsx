import { Card, Tabs } from '@/components/ui';
import { FeeItemView } from './FeeItemView';
import { PlanView } from './PlanView';
import type { LineDraft, OpenItem, PlanYear } from './types';

/**
 * Everything the student still owes, each with what this payment puts
 * towards it, laid out by the plan's payments or by fee item. Both views
 * show the same split, so switching between them changes nothing.
 */
export function OwedItems({
    plans,
    items,
    lines,
    chosenTerms,
    onChange,
    onChooseTerm,
    errorFor,
}: {
    plans: PlanYear[];
    items: OpenItem[];
    lines: LineDraft[];
    chosenTerms: string[];
    onChange: (lines: LineDraft[]) => void;
    onChooseTerm: (key: string, chosen: boolean) => void;
    /** What the server said about the line for this item, if anything. */
    errorFor: (itemId: number) => string | undefined;
}) {
    const set = (id: number, changes: Partial<LineDraft>) =>
        onChange(lines.map((line) => (line.id === id ? { ...line, ...changes } : line)));

    return (
        <Card
            title="What is owed"
            description="The total received fills these from the top, or only the payments you tick. Any amount can be changed before saving."
        >
            <Tabs
                id="owed"
                tabs={[
                    {
                        id: 'due-date',
                        label: 'By due date',
                        content: (
                            <PlanView
                                plans={plans}
                                items={items}
                                lines={lines}
                                chosenTerms={chosenTerms}
                                onChooseTerm={onChooseTerm}
                                onSet={set}
                                errorFor={errorFor}
                            />
                        ),
                    },
                    {
                        id: 'fee-item',
                        label: 'By fee item',
                        content: <FeeItemView items={items} lines={lines} onSet={set} errorFor={errorFor} />,
                    },
                ]}
            />
        </Card>
    );
}
