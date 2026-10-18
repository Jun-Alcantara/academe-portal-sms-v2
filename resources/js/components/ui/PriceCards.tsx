import { useMemo, useState } from 'react';
import { Badge } from './Alert';
import { formatPeso } from './MoneyInput';
import { PlanSchedule, PriceLines } from './PriceCardSections';
import {
    chosenRows,
    columnTotal,
    firstChoices,
    isRange,
    optionGroups,
    paymentCount,
    perPaymentTotal,
    spreadRows,
    upfrontRows,
    type ChosenOptions,
    type PriceGridColumn,
    type PriceGridRow,
    type PriceTotal,
} from './priceTable';

/**
 * The same price list a PriceGrid edits, laid out the way a pricing page
 * is: the ways of paying side by side, each headed by what it comes to,
 * then what that covers and when it falls due.
 *
 * Which way of paying is cheapest, what it buys, and when the money is
 * wanted are the questions somebody actually brings to a schedule of
 * fees, and a grid of boxes answers them last. Columns side by side
 * answer them in that order, which is also how a family will be shown
 * this on the admission form.
 *
 * Nothing a plan is not charged for is listed in its column. Absence is
 * the message, the same way a cheaper subscription simply lacks what a
 * dearer one has, and how many are missing is said at the foot, so it
 * still cannot be overlooked.
 *
 * A thing that comes in sizes is one line with the size underneath it,
 * not a line per size: a family buys one uniform. Picking a size prices
 * that line, and every column at once, because the size chosen is the family's,
 * not the payment plan's, so comparing plans means comparing them on the
 * same choices.
 *
 * The rows and columns are PriceGrid's, deliberately. These are two ways
 * of showing one table, and a second set of types would let them drift
 * into being two different tables. Both take their totals from the same
 * place too, so the two can never disagree.
 */
export function PriceCards({
    rows,
    columns,
    priceAt,
    empty,
}: {
    rows: PriceGridRow[];
    columns: PriceGridColumn[];
    /** What one cell holds, in whole centavos. Null means not charged. */
    priceAt: (rowKey: string, columnKey: string) => number | null;
    /** Shown instead of the columns when there is nothing priced at all. */
    empty?: string;
}) {
    /*
     * Which size each thing is being priced at. Held for the whole
     * table rather than per column, because the size is the family's
     * choice and does not change with how they pay.
     */
    const [chosen, setChosen] = useState<ChosenOptions>(() => firstChoices(rows));
    const groups = useMemo(() => optionGroups(rows), [rows]);

    /*
     * Rows the school has since added arrive without a choice, which
     * would drop every one of their sizes from the table. Anything not
     * answered for falls back to the first.
     */
    const answered: ChosenOptions = { ...firstChoices(rows), ...chosen };
    const shown = chosenRows(rows, answered);

    const choicesFor = (row: PriceGridRow) => {
        const group = row.groupKey === undefined ? undefined : groups[row.groupKey];

        return group === undefined
            ? null
            : group.map((option) => ({
                  value: option.key,
                  label: option.option ?? option.label,
              }));
    };

    if (columns.length === 0 || rows.length === 0) {
        return (
            <p className="text-muted-foreground py-2 text-sm">{empty ?? 'Nothing priced yet.'}</p>
        );
    }

    return (
        /* One row however many ways there are to pay, scrolling inside
           itself rather than wrapping. Plans are read against each other,
           and one that has wrapped onto a second line is one you have to
           remember rather than compare. */
        <div className="ring-card-line overflow-x-auto rounded-xl ring-1">
            <div
                className="divide-card-divider grid divide-x"
                style={{ gridTemplateColumns: `repeat(${columns.length}, minmax(17rem, 1fr))` }}
            >
                {columns.map((column) => (
                    <PlanColumn
                        key={column.key}
                        column={column}
                        rows={shown}
                        priceAt={(rowKey) => priceAt(rowKey, column.key)}
                        choicesFor={choicesFor}
                        onChoose={(groupKey, rowKey) =>
                            setChosen({ ...answered, [groupKey]: rowKey })
                        }
                    />
                ))}
            </div>
        </div>
    );
}

/** One way of paying: what it comes to, what it covers, and when. */
function PlanColumn({
    column,
    rows,
    priceAt,
    choicesFor,
    onChoose,
}: {
    column: PriceGridColumn;
    rows: PriceGridRow[];
    priceAt: (rowKey: string) => number | null;
    choicesFor: (row: PriceGridRow) => { value: string; label: string }[] | null;
    onChoose: (groupKey: string, rowKey: string) => void;
}) {
    const payments = paymentCount(column);
    const total = columnTotal(rows, priceAt);
    const each = perPaymentTotal(rows, priceAt, payments);

    const upfront = upfrontRows(rows).filter((row) => priceAt(row.key) !== null);
    const spread = spreadRows(rows).filter((row) => priceAt(row.key) !== null);
    const notCharged = rows.length - upfront.length - spread.length;

    return (
        <div className="bg-card flex flex-col">
            {/*
             * The heads are a band of their own so the eye can run across
             * the prices without the lists getting in the way, and every
             * one is the same height, badge or no badge, so that band is a
             * straight line rather than a ragged one.
             */}
            <div className="border-card-divider flex h-28 flex-col justify-center border-b px-5">
                <div className="flex flex-wrap items-center gap-2">
                    <h4 className="text-foreground text-2xl font-semibold">{column.label}</h4>
                    {payments > 1 && <Badge tone="info">{payments} payments</Badge>}
                </div>

                <p className="mt-1.5 text-sm">
                    <span className="text-foreground font-semibold tabular-nums">
                        <Figures total={total} />
                    </span>
                    {each && (
                        <span className="text-muted-foreground">
                            {' '}
                            &middot; <Figures total={each} /> each
                        </span>
                    )}
                </p>
            </div>

            <div className="flex grow flex-col gap-5 p-5">
                {/*
                 * What is wanted at enrollment is kept apart from what is
                 * spread. They fall at different times and one of them is
                 * the money a family has to find on the first day, which
                 * is the number they most want to know.
                 */}
                {upfront.length > 0 && (
                    <PriceLines
                        title="Paid at enrollment"
                        rows={upfront}
                        priceAt={priceAt}
                        scope={`upfront-${column.key}`}
                        choicesFor={choicesFor}
                        onChoose={onChoose}
                        withTotal
                    />
                )}

                <PriceLines
                    title={payments > 1 ? `Split across ${payments} payments` : 'Paid in full'}
                    rows={spread}
                    priceAt={priceAt}
                    scope={`spread-${column.key}`}
                    choicesFor={choicesFor}
                    onChoose={onChoose}
                    withTotal={upfront.length > 0}
                    empty="Nothing is spread on this plan."
                />

                {column.payments && payments > 1 && (
                    <PlanSchedule
                        payments={column.payments}
                        rows={spread}
                        priceAt={priceAt}
                    />
                )}

                {notCharged > 0 && (
                    <p className="text-muted-foreground text-xs">
                        {notCharged} other {notCharged === 1 ? 'charge is' : 'charges are'} not
                        made on this plan.
                    </p>
                )}
            </div>
        </div>
    );
}

/** One amount, or two where it depends on the size chosen. */
export function Figures({ total }: { total: PriceTotal }) {
    if (! isRange(total)) {
        return <>{formatPeso(total.low)}</>;
    }

    return (
        <>
            {formatPeso(total.low)}
            <span className="whitespace-nowrap"> &ndash; {formatPeso(total.high)}</span>
        </>
    );
}
