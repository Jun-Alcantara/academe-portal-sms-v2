import { Badge, Card, Checkbox, MoneyInput, formatPeso } from '@/components/ui';
import type { LineDraft, OpenItem } from './types';

/**
 * Everything the student still owes, oldest due first, each with what this
 * payment puts towards it. Ticked and filled from the total received; the
 * cashier can untick an item or change its amount.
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

    return (
        <Card
            title="What is owed"
            description="Oldest due first. Untick an item or change its amount before saving."
        >
            <ul className="divide-card-divider -my-2 divide-y">
                {items.map((item) => {
                    const line = lines.find((candidate) => candidate.id === item.id);
                    const error = errorFor(item.id);

                    return (
                        <li key={item.id} className="py-3">
                            <div className="flex flex-wrap items-start justify-between gap-3">
                                <Checkbox
                                    label={item.label}
                                    help={<DueLine item={item} />}
                                    checked={line?.ticked ?? false}
                                    onChange={(event) =>
                                        set(item.id, {
                                            ticked: event.target.checked,
                                            amount: event.target.checked ? item.left : 0,
                                        })
                                    }
                                />
                                <div className="w-36 shrink-0">
                                    <MoneyInput
                                        aria-label={`Amount for ${item.label}`}
                                        valueCentavos={line?.ticked ? line.amount : null}
                                        disabled={!line?.ticked}
                                        hasError={Boolean(error)}
                                        onChange={(amount) => set(item.id, { amount })}
                                    />
                                </div>
                            </div>
                            {error && <p className="text-destructive mt-1 text-xs">{error}</p>}
                        </li>
                    );
                })}
            </ul>
        </Card>
    );
}

function DueLine({ item }: { item: OpenItem }) {
    return (
        <span className="flex flex-wrap items-center gap-x-2 gap-y-1">
            <span>
                Due {item.dueOn} &middot; {formatPeso(item.left)} left
            </span>
            {item.overdue && <Badge tone="error">Overdue</Badge>}
        </span>
    );
}
