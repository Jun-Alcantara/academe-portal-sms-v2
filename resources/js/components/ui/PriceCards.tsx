import { useMemo, useState } from 'react';
import { PlanColumn, type PlanPick } from './PlanColumn';
import {
    chosenRows,
    firstChoices,
    optionGroups,
    type ChosenOptions,
    type PriceGridColumn,
    type PriceGridRow,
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
    pick,
    chosen: chosenOutside,
}: {
    rows: PriceGridRow[];
    columns: PriceGridColumn[];
    /** What one cell holds, in whole centavos. Null means not charged. */
    priceAt: (rowKey: string, columnKey: string) => number | null;
    /** Shown instead of the columns when there is nothing priced at all. */
    empty?: string;
    /** Given, each column can be chosen, as a family does on the admission form. */
    pick?: PlanPick;
    /**
     * Sizes already chosen somewhere else, by group key to row key, such as
     * the admission form asking for them before the plans. The cards are
     * then priced on these, and offer no size picker of their own.
     */
    chosen?: ChosenOptions;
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
    const answered: ChosenOptions = { ...firstChoices(rows), ...(chosenOutside ?? chosen) };
    const shown = chosenRows(rows, answered);

    const choicesFor = (row: PriceGridRow) => {
        const group =
            row.groupKey === undefined || chosenOutside ? undefined : groups[row.groupKey];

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
                style={{
                    gridTemplateColumns: `repeat(${columns.length}, minmax(17rem, 1fr))`,
                }}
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
                        pick={pick}
                    />
                ))}
            </div>
        </div>
    );
}
