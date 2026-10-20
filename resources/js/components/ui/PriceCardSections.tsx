import type { ReactNode } from 'react';
import { formatPeso } from './MoneyInput';
import { Radio } from './Choice';
import {
    columnTotal,
    splitEvenly,
    type PriceGridPayment,
    type PriceGridRow,
} from './priceTable';

/*
 * The parts a plan's column is built from: the list of what it covers,
 * and the schedule of when it falls due.
 *
 * Apart from the column that arranges them because they are two
 * different readings of the same prices (what you are paying for, and
 * when you are paying it), and together they made one file nobody could
 * hold in their head.
 */

/** A headed list of charges, with what they come to underneath. */
export function PriceLines({
    title,
    rows,
    priceAt,
    scope = 'prices',
    choicesFor,
    onChoose,
    withTotal = false,
    empty,
}: {
    title: string;
    rows: PriceGridRow[];
    priceAt: (rowKey: string) => number | null;
    /**
     * What makes this list's radio ids and groups unique. The same sizes
     * are offered in every plan's column, and radios sharing a name are
     * one set, so without it, picking Large under Monthly would unpick
     * Medium under Cash rather than changing both.
     */
    scope?: string;
    /** The sizes this line could be, where there is more than one. */
    choicesFor?: (row: PriceGridRow) => { value: string; label: string }[] | null;
    onChoose?: (groupKey: string, rowKey: string) => void;
    /**
     * Whether to total the list. Worth saying where a column is split in
     * two, because what is wanted at enrollment and what is spread are two
     * different sums. It is noise where the column is the whole of it and
     * the head already says the total.
     */
    withTotal?: boolean;
    empty?: string;
}) {
    if (rows.length === 0) {
        return empty === undefined ? null : (
            <Section title={title}>
                <p className="text-muted-foreground text-sm">{empty}</p>
            </Section>
        );
    }

    const total = columnTotal(rows, priceAt);

    return (
        <Section title={title}>
            <ul className="space-y-2.5">
                {rows.map((row) => {
                    const choices = choicesFor?.(row) ?? null;

                    return (
                        <li key={row.key}>
                            <span className="flex items-baseline justify-between gap-3">
                                <span className="min-w-0 text-sm">
                                    <span className="text-foreground">{row.label}</span>
                                    {/* The size is said by the chooser
                                        below where there is one, so
                                        repeating it here says it twice. */}
                                    {row.option && choices === null && (
                                        <span className="text-muted-foreground">
                                            {' '}
                                            ({row.option})
                                        </span>
                                    )}
                                </span>
                                <span className="text-foreground shrink-0 text-sm tabular-nums">
                                    {formatPeso(priceAt(row.key) ?? 0)}
                                </span>
                            </span>

            {/* One line for the thing, and underneath it the size
                                being priced. A family buys one uniform, so
                                the column shows one price and this is what
                                decides which.

                                Radios rather than a dropdown: the sizes are
                                few and what matters is seeing them all at
                                once beside the price they would make. A
                                dropdown hides every size but the chosen
                                one, which is the opposite of the job. */}
                            {choices !== null && row.groupKey !== undefined && (
                                <span className="mt-1.5 block space-y-1 ps-0.5">
                                    {choices.map((choice) => (
                                        <Radio
                                            key={choice.value}
                                            size="sm"
                                            id={`${scope}-${choice.value}`}
                                            name={`${scope}-${row.groupKey ?? ''}`}
                                            label={choice.label}
                                            checked={choice.value === row.key}
                                            onChange={() =>
                                                onChoose?.(row.groupKey as string, choice.value)
                                            }
                                        />
                                    ))}
                                </span>
                            )}
                        </li>
                    );
                })}
            </ul>

            {withTotal && (
                <p className="border-card-divider text-foreground mt-2 flex items-baseline justify-between gap-3 border-t pt-2 text-sm font-semibold tabular-nums">
                    <span>Total</span>
                    <span>
                        {formatPeso(total.low)}
                        {total.low !== total.high && (
                            <span className="whitespace-nowrap">
                                {' '}
                                &ndash; {formatPeso(total.high)}
                            </span>
                        )}
                    </span>
                </p>
            )}
        </Section>
    );
}

/**
 * When each payment falls and what it comes to.
 *
 * The amounts are shared out to the centavo rather than divided and
 * rounded, so reading down the column adds up to exactly the total above
 * it (see splitEvenly). Where the total depends on which size is chosen,
 * each payment does too, and both ends are shown.
 *
 * A payment with no date is one nobody has filled in on the due dates
 * screen yet. It still carries its share, because what is owed does not
 * wait on somebody choosing a day for it.
 */
export function PlanSchedule({
    payments,
    rows,
    priceAt,
}: {
    payments: PriceGridPayment[];
    rows: PriceGridRow[];
    priceAt: (rowKey: string) => number | null;
}) {
    const total = columnTotal(rows, priceAt);
    const low = splitEvenly(total.low, payments.length);
    const high = splitEvenly(total.high, payments.length);

    return (
        <Section title="When it falls due">
            <ul className="space-y-1.5">
                {payments.map((payment, at) => (
                    <li key={payment.key} className="flex items-baseline justify-between gap-3">
                        <span className="min-w-0 text-sm">
                            <span className="text-foreground block truncate">{payment.label}</span>
                            <span className="text-muted-foreground block text-xs">
                                {payment.dueOn === null ? 'No date yet' : readable(payment.dueOn)}
                            </span>
                        </span>

                        <span className="text-foreground shrink-0 text-sm tabular-nums">
                            {formatPeso(low[at])}
                            {low[at] !== high[at] && (
                                <span className="whitespace-nowrap">
                                    {' '}
                                    &ndash; {formatPeso(high[at])}
                                </span>
                            )}
                        </span>
                    </li>
                ))}
            </ul>
        </Section>
    );
}

/** A small heading and what sits under it. */
function Section({ title, children }: { title: string; children: ReactNode }) {
    return (
        <div>
            <p className="text-muted-foreground mb-2 text-xs font-semibold tracking-wide uppercase">
                {title}
            </p>
            {children}
        </div>
    );
}

/**
 * A date as somebody reads it rather than as it is stored.
 *
 * Written out rather than in numbers: 06/07 is two different days
 * depending on who is reading it, and a due date is exactly the thing
 * nobody should have to guess at.
 */
function readable(iso: string): string {
    const [year, month, day] = iso.split('-').map(Number);

    return new Date(year, month - 1, day).toLocaleDateString('en-PH', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
}
