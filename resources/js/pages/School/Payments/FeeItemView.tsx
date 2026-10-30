import { formatPeso } from '@/components/ui';
import { byFeeItem } from './owedGroups';
import { OwedRow } from './OwedRow';
import type { LineDraft, OpenItem } from './types';

/**
 * What is owed under each fee item, each with what is left on it in all.
 * Every row names the payment it is and when it falls due.
 */
export function FeeItemView({
    items,
    lines,
    onSet,
    errorFor,
}: {
    items: OpenItem[];
    lines: LineDraft[];
    onSet: (itemId: number, changes: Partial<LineDraft>) => void;
    errorFor: (itemId: number) => string | undefined;
}) {
    return (
        <div className="space-y-5">
            {byFeeItem(items).map((group) => (
                <section key={group.key} aria-label={group.title}>
                    <div className="border-border flex flex-wrap items-center justify-between gap-x-3 gap-y-1 border-b pb-2">
                        <h4 className="text-foreground font-semibold">{group.title}</h4>
                        <span className="text-muted-foreground tabular-nums">{formatPeso(group.left)} left</span>
                    </div>
                    <ul className="divide-card-divider divide-y">
                        {group.items.map((item) => (
                            <OwedRow
                                key={item.id}
                                id={`fee-item-${item.id}`}
                                item={item}
                                label={item.part}
                                showDue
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
