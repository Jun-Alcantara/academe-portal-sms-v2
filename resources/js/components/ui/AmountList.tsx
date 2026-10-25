import type { ReactNode } from 'react';

export interface AmountLine {
    /** Unique within the list. */
    key: string | number;
    label: ReactNode;
    /** A quieter second line under the label, such as a due date or what was taken off. */
    note?: ReactNode;
    /** Already written for reading, e.g. "₱7,500.00". */
    amount: ReactNode;
}

interface AmountListProps {
    lines: AmountLine[];
    /** A last line set apart by a rule, e.g. the total. Left off, there is none. */
    total?: { label: ReactNode; amount: ReactNode };
    /** Shown instead of the lines when there are none. */
    empty?: ReactNode;
}

/**
 * Things and what each comes to, read down like a bill: the label on the
 * left, the amount lined up on the right, and a total under a rule.
 *
 * Amounts arrive written out, so the list never decides how money reads.
 * The figures use tabular numbers, so the centavos line up down the column.
 */
export function AmountList({ lines, total, empty }: AmountListProps) {
    if (lines.length === 0) {
        return <p className="text-muted-foreground text-sm">{empty ?? 'Nothing here yet.'}</p>;
    }

    return (
        <div>
            <ul className="divide-card-divider -my-2 divide-y">
                {lines.map((line) => (
                    <li key={line.key} className="flex items-baseline justify-between gap-4 py-2">
                        <span className="min-w-0 text-sm">
                            <span className="text-foreground block">{line.label}</span>
                            {line.note && (
                                <span className="text-muted-foreground block text-xs">
                                    {line.note}
                                </span>
                            )}
                        </span>
                        <span className="text-foreground shrink-0 text-sm tabular-nums">
                            {line.amount}
                        </span>
                    </li>
                ))}
            </ul>

            {total && (
                <p className="border-card-divider text-foreground mt-2 flex items-baseline justify-between gap-4 border-t pt-2 text-sm font-semibold tabular-nums">
                    <span>{total.label}</span>
                    <span>{total.amount}</span>
                </p>
            )}
        </div>
    );
}
