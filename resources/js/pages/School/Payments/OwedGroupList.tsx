import { Badge, formatPeso } from '@/components/ui';
import type { OwedGroup } from './owedGroups';
import { OwedRow } from './OwedRow';
import type { LineDraft, OpenItem } from './types';

type GroupedBy = 'dueDate' | 'feeItem';

/**
 * What a row says, given what its heading already says. Under a due date a
 * row names its fee item; under a fee item it names the payment and its due
 * date, with Overdue on the row rather than on the heading.
 */
const looks: Record<GroupedBy, { label: (item: OpenItem) => string; rowShowsDue: boolean }> = {
    dueDate: { label: (item) => item.label, rowShowsDue: false },
    feeItem: { label: (item) => item.part, rowShowsDue: true },
};

/** The items owed under their headings, each heading with what is left on its items together. */
export function OwedGroupList({
    groups,
    groupedBy,
    lines,
    onSet,
    errorFor,
}: {
    groups: OwedGroup[];
    groupedBy: GroupedBy;
    lines: LineDraft[];
    onSet: (itemId: number, changes: Partial<LineDraft>) => void;
    errorFor: (itemId: number) => string | undefined;
}) {
    const look = looks[groupedBy];

    return (
        <div className="space-y-5">
            {groups.map((group) => (
                <section key={group.key} aria-label={group.title}>
                    <GroupHeading group={group} showOverdue={!look.rowShowsDue} />
                    <ul className="divide-card-divider divide-y">
                        {group.items.map((item) => (
                            <OwedRow
                                key={item.id}
                                item={item}
                                label={look.label(item)}
                                showDue={look.rowShowsDue}
                                line={lines.find((line) => line.id === item.id)}
                                error={errorFor(item.id)}
                                onSet={(changes) => onSet(item.id, changes)}
                            />
                        ))}
                    </ul>
                </section>
            ))}
        </div>
    );
}

function GroupHeading({ group, showOverdue }: { group: OwedGroup; showOverdue: boolean }) {
    return (
        <div className="border-border flex flex-wrap items-center justify-between gap-x-3 gap-y-1 border-b pb-2">
            <h4 className="text-foreground flex flex-wrap items-center gap-2 font-semibold">
                {group.title}
                {showOverdue && group.overdue && <Badge tone="error">Overdue</Badge>}
            </h4>
            <span className="text-muted-foreground tabular-nums">{formatPeso(group.left)} left</span>
        </div>
    );
}
