import { Card, Tabs } from '@/components/ui';
import { OwedGroupList } from './OwedGroupList';
import { byDueDate, byFeeItem } from './owedGroups';
import type { LineDraft, OpenItem } from './types';

/**
 * Everything the student still owes, each with what this payment puts
 * towards it, grouped by due date or by fee item. Both views tick and fill
 * the same lines, so switching between them changes nothing: the total
 * received still fills the oldest first, and the cashier can untick an item
 * or change its amount in either.
 */
export function OwedItems({
    items,
    lines,
    onChange,
    errorFor,
}: {
    items: OpenItem[];
    lines: LineDraft[];
    onChange: (lines: LineDraft[]) => void;
    /** What the server said about the line for this item, if anything. */
    errorFor: (itemId: number) => string | undefined;
}) {
    const set = (id: number, changes: Partial<LineDraft>) =>
        onChange(lines.map((line) => (line.id === id ? { ...line, ...changes } : line)));

    const list = { lines, onSet: set, errorFor };

    return (
        <Card
            title="What is owed"
            description="The total received fills the oldest due first. Untick an item or change its amount before saving."
        >
            <Tabs
                id="owed"
                tabs={[
                    {
                        id: 'due-date',
                        label: 'By due date',
                        content: <OwedGroupList groups={byDueDate(items)} groupedBy="dueDate" {...list} />,
                    },
                    {
                        id: 'fee-item',
                        label: 'By fee item',
                        content: <OwedGroupList groups={byFeeItem(items)} groupedBy="feeItem" {...list} />,
                    },
                ]}
            />
        </Card>
    );
}
