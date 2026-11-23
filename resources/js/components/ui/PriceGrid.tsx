import { formatPeso } from './MoneyInput';
import { Cell, HeadCell, LIT, NameCell, OptionCell, RemoveButton, UpfrontTick } from './PriceGridCells';
import {
    columnTotal,
    isRange,
    paymentCount,
    perPaymentTotal,
    type PriceGridColumn,
    type PriceGridRow,
    type PriceTotal,
} from './priceTable';
import { useJustMoved, useRowMoves } from './useRowMoves';

export type { PriceGridColumn, PriceGridRow } from './priceTable';

/**
 * A column's total, which is a range wherever something comes in sizes:
 * a student buys one of them, so the cheapest and the dearest are the
 * two ends of what this plan can come to.
 */
function Total({ total, each }: { total: PriceTotal; each: PriceTotal | null }) {
    return (
        <span className="block">
            <Figures total={total} />

            {/* What one payment of the whole column comes to. Only what
                is actually spread counts towards it. See
                perPaymentTotal. */}
            {/* Kept as an empty line when there is nothing to say, so
                every total starts on the same line. */}
            {each ? (
                <span className="text-muted-foreground mt-0.5 block text-xs font-normal">
                    <Figures total={each} /> each
                </span>
            ) : (
                <span className="mt-0.5 block h-4" aria-hidden="true" />
            )}
        </span>
    );
}

/**
 * One amount, or two where it depends on the size chosen.
 *
 * The dash travels with the figure after it, so a total too wide for its
 * column wraps as two amounts rather than stranding the dash at the end
 * of the first line.
 */
function Figures({ total }: { total: PriceTotal }) {
    if (! isRange(total)) {
        return <>{formatPeso(total.low)}</>;
    }

    return (
        <>
            {formatPeso(total.low)}{' '}
            <span className="whitespace-nowrap">
                <span className="text-muted-foreground">– </span>
                {formatPeso(total.high)}
            </span>
        </>
    );
}

/**
 * How many rows this one's name cell covers, or 0 when a row above
 * already covers it.
 *
 * Rows of one thing arrive together, so consecutive rows sharing a
 * groupKey are the run to merge.
 */
function nameSpan(rows: PriceGridRow[], index: number): number {
    const group = rows[index].groupKey;

    if (group === undefined) {
        return 1;
    }

    if (index > 0 && rows[index - 1].groupKey === group) {
        return 0;
    }

    let span = 1;

    while (index + span < rows.length && rows[index + span].groupKey === group) {
        span++;
    }

    return span;
}

/**
 * The line under a row. A solid, heavier one where one fee item ends and
 * the next begins; a light dashed one between the sizes of the same item,
 * so each item reads as one block.
 */
function lineUnder(rows: PriceGridRow[], index: number): string {
    const group = rows[index].groupKey;
    const endsItem =
        group === undefined || index === rows.length - 1 || rows[index + 1].groupKey !== group;

    return endsItem ? 'border-card-line border-b-2' : 'border-table-line border-b border-dashed';
}

/** The rows one name cell stands for: itself and every size under it. */
function groupAt(rows: PriceGridRow[], index: number): PriceGridRow[] {
    return rows.slice(index, index + nameSpan(rows, index));
}

/**
 * A price for every row against every column, with a total under each
 * column.
 *
 * Built for a schedule of fees (what a grade level charges for, against
 * each way of paying), where the same thing honestly costs different
 * amounts depending on how it is paid. Nothing here works one price out
 * from another: every number is typed.
 *
 * AN EMPTY CELL IS NOT ZERO. Blank means this is not charged on that
 * column at all; it shows a dash and stays out of the total. A typed 0 is
 * charged, and charged nothing. The two read differently on a bill, so the
 * grid keeps them apart rather than tidying blanks into zeroes.
 *
 * TOTALS ARE NEVER STORED. Each one is added up from the cells above it on
 * every render, because a total kept anywhere else is wrong the moment a
 * cell under it changes and says nothing about it.
 *
 * The rows are given to it, not worked out. Which things a grade level
 * pays for is a list its school builds, so a grade level that does not
 * pay for PE Uniform has no PE Uniform row, not an empty one.
 *
 * It scrolls inside itself. Six payment plans is a genuinely wide table,
 * and a page that slides sideways loses its own navigation. The names stay
 * put against the left edge while the prices scroll past them.
 */
export function PriceGrid({
    rows,
    columns,
    priceAt,
    onChange,
    onRemoveRow,
    onSplitChange,
    rowHeader = 'Item',
    readOnly = false,
}: {
    rows: PriceGridRow[];
    columns: PriceGridColumn[];
    /** What one cell holds, in whole centavos. Null means not charged. */
    priceAt: (rowKey: string, columnKey: string) => number | null;
    onChange: (rowKey: string, columnKey: string, centavos: number | null) => void;
    /** Takes a row off the list entirely. Without it, rows cannot be removed. */
    onRemoveRow?: (rowKey: string) => void;
    /**
     * Offers a "Paid on enrollment" tick under each name. Every size of
     * one thing is ticked together, so it is handed all of their keys.
     * Without it, how a row is paid is fixed by splitAcrossPayments.
     */
    onSplitChange?: (rowKeys: string[], split: boolean) => void;
    /** What the column of names is headed. */
    rowHeader?: string;
    readOnly?: boolean;
}) {
    const total = (columnKey: string) =>
        columnTotal(rows, (rowKey) => priceAt(rowKey, columnKey));

    const removable = Boolean(onRemoveRow) && ! readOnly;
    const rowRef = useRowMoves(rows.map((row) => row.key));
    const justMoved = useJustMoved();

    /* A row's cells: its line underneath, and lit up while it has just moved. */
    const look = (index: number) =>
        `${lineUnder(rows, index)} transition-colors duration-700 ${
            justMoved.isMoved(rows[index].key) ? LIT : 'bg-card'
        }`;
    const hasOptions = rows.some((row) => row.option);

    return (
        <div className="ring-card-line overflow-x-auto rounded-xl ring-1">
            <table className="min-w-full border-separate border-spacing-0">
                <thead>
                    <tr>
                        <HeadCell sticky>{rowHeader}</HeadCell>
                        {hasOptions && <HeadCell sticky="second">Option</HeadCell>}
                        {columns.map((column) => (
                            <HeadCell key={column.key} payments={paymentCount(column)}>
                                {column.label}
                            </HeadCell>
                        ))}
                        {removable && (
                            <HeadCell>
                                <span className="sr-only">Take off the list</span>
                            </HeadCell>
                        )}
                    </tr>
                </thead>

                <tbody>
                    {rows.map((row, index) => (
                        <tr key={row.key} ref={rowRef(row.key)}>
                            {/* Written once for the whole of one thing.
                                Three rows each headed "Uniform" reads as
                                three uniforms. */}
                            {nameSpan(rows, index) > 0 && (
                                <NameCell
                                    label={row.label}
                                    note={row.note}
                                    lit={justMoved.isMoved(row.key)}
                                    rowSpan={nameSpan(rows, index)}
                                >
                                    {onSplitChange && ! readOnly && (
                                        <UpfrontTick
                                            label={row.label}
                                            disabled={row.locked}
                                            checked={row.splitAcrossPayments === false}
                                            onChange={(upfront) => {
                                                const keys = groupAt(rows, index).map(
                                                    (each) => each.key,
                                                );
                                                justMoved.mark(keys, upfront);
                                                onSplitChange(keys, ! upfront);
                                            }}
                                        />
                                    )}

                                    {/* Ticked rows go first, so say so, or the
                                        row seems to vanish from under the click. */}
                                    {justMoved.isMoved(row.key) && justMoved.wentToTop && (
                                        <span className="text-accent-ink mt-1 block text-xs font-medium">
                                            Moved to the top
                                        </span>
                                    )}
                                </NameCell>
                            )}

                            {hasOptions && <OptionCell className={look(index)}>{row.option}</OptionCell>}

                            {columns.map((column) => (
                                <td
                                    key={column.key}
                                    className={`${look(index)} px-2 py-1.5 text-end`}
                                >
                                    <Cell
                                        label={`${row.label} on ${column.label}`}
                                        centavos={priceAt(row.key, column.key)}
                                        placeholder={row.placeholder}
                                        readOnly={readOnly || row.locked === true}
                                        onChange={(centavos) =>
                                            onChange(row.key, column.key, centavos)
                                        }
                                    />
                                </td>
                            ))}

                            {removable && (
                                <td className={`${look(index)} px-2 py-1.5 text-end`}>
                                    {! row.locked && (
                                        <RemoveButton
                                            label={row.label}
                                            onClick={() => onRemoveRow?.(row.key)}
                                        />
                                    )}
                                </td>
                            )}
                        </tr>
                    ))}

                    <tr>
                        <NameCell label="Total" strong colSpan={hasOptions ? 2 : 1}>
                            {/* A range is the cheapest and the dearest size,
                                which a family will not see coming without
                                this. */}
                            {columns.some((column) => isRange(total(column.key))) && (
                                <span className="text-muted-foreground mt-0.5 block text-xs font-normal">
                                    Depends on the option selected
                                </span>
                            )}
                        </NameCell>

                        {columns.map((column) => (
                            <td
                                key={column.key}
                                className="bg-muted text-foreground px-4 py-3 text-end align-top text-sm font-semibold tabular-nums"
                            >
                                <Total
                                    total={total(column.key)}
                                    each={perPaymentTotal(
                                        rows,
                                        (rowKey) => priceAt(rowKey, column.key),
                                        paymentCount(column),
                                    )}
                                />
                            </td>
                        ))}
                        {removable && <td className="bg-muted" />}
                    </tr>
                </tbody>
            </table>
        </div>
    );
}
