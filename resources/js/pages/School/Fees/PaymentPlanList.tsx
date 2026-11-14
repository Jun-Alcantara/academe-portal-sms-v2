import type { ReactNode } from 'react';
import { Badge, MasterDetailPane } from '@/components/ui';
import { missingDueDates, type PaymentPlanRow } from './types';

/**
 * The left-hand half of the payment plans screen: every way a family can
 * pay.
 *
 * No search box, unlike fee items. A school has three or four ways to pay
 * and they all fit on screen. A search over four rows is furniture. Add
 * a payment plan lives above the card, beside Save, so both screens are
 * worked the same way.
 *
 * Not arranged by hand either. The plans read A to Z; the payments inside
 * one keep the order they were written in, because that is a sequence.
 */
export function PaymentPlanList({
    rows,
    dated,
    selectedKey,
    isDirty,
    hasError,
    onSelect,
    after,
}: {
    rows: PaymentPlanRow[];
    /** Whether there is a school year on screen to count missing dates in. */
    dated: boolean;
    selectedKey: string | null;
    isDirty: (row: PaymentPlanRow) => boolean;
    hasError: (row: PaymentPlanRow) => boolean;
    onSelect: (key: string) => void;
    /** Shown under the list, such as the ready-made plans to add. */
    after?: ReactNode;
}) {
    return (
        <MasterDetailPane title="Ways to pay">
            {rows.length === 0 ? (
                <p className="text-muted-foreground py-2 text-sm">Nothing here yet.</p>
            ) : (
                <ul className="space-y-0.5" aria-label="Payment plans">
                    {[...rows]
                        .sort((a, b) => a.name.localeCompare(b.name, undefined, { numeric: true }))
                        .map((row) => (
                            <li key={row.key}>
                                <PaymentPlanSummary
                                    row={row}
                                    undated={dated ? missingDueDates(row) : 0}
                                    dirty={isDirty(row)}
                                    refused={hasError(row)}
                                    selected={row.key === selectedKey}
                                    onSelect={() => onSelect(row.key)}
                                />
                            </li>
                        ))}
                </ul>
            )}
            {after}
        </MasterDetailPane>
    );
}

function PaymentPlanSummary({
    row,
    undated,
    dirty,
    refused,
    selected,
    onSelect,
}: {
    row: PaymentPlanRow;
    /** Payments with no date in the year on screen. */
    undated: number;
    dirty: boolean;
    /** The last save complained about this one. */
    refused: boolean;
    selected: boolean;
    onSelect: () => void;
}) {
    const payments = `${row.payments.length} ${row.payments.length === 1 ? 'payment' : 'payments'}`;
    const count = undated === 0 ? payments : `${payments}, ${undated} without a date`;

    return (
        <button
            type="button"
            onClick={onSelect}
            aria-current={selected ? 'true' : undefined}
            className={[
                'focus-visible:ring-ring block w-full rounded-lg px-2 py-1.5 text-start transition-colors',
                'focus-visible:ring-2 focus-visible:outline-none',
                selected ? 'bg-primary/20 font-semibold' : 'hover:bg-muted-hover',
            ].join(' ')}
        >
            <span className="text-foreground block truncate text-sm">
                {row.name.trim() === '' ? 'New payment plan' : row.name}
            </span>
            <span className="text-muted-foreground block text-xs">{count}</span>

            {/* One Save writes every changed plan at once, so the list is
                where a plan says it is waiting, or was refused. On its own
                line, so it never squeezes the name. */}
            {(refused || dirty) && (
                <span className="mt-1 block">
                    {refused ? (
                        <Badge tone="error">Needs fixing</Badge>
                    ) : (
                        <Badge tone="warning">Not saved</Badge>
                    )}
                </span>
            )}
        </button>
    );
}
