import type { ReactNode } from 'react';

export interface Column<Row> {
    key: string;
    header: ReactNode;
    /** Pulls the cell's contents out of a row. */
    cell: (row: Row) => ReactNode;
    /** Right-align, for money and counts. */
    numeric?: boolean;
    /** Where the heading and cells sit. Defaults to the start, or the end for a numeric column. */
    align?: Align;
}

type Align = 'start' | 'center' | 'end';

const alignments: Record<Align, string> = {
    start: 'text-start',
    center: 'text-center',
    end: 'text-end',
};

function alignOf<Row>(column: Column<Row>): string {
    return alignments[column.align ?? (column.numeric ? 'end' : 'start')];
}

interface TableProps<Row> {
    columns: Column<Row>[];
    rows: Row[];
    rowKey: (row: Row) => string;
    /** Replaces the rows with placeholder bars. The headings stay put. */
    loading?: boolean;
    /** Announced to screen readers while loading, e.g. "Searching…". */
    loadingLabel?: string;
    /** Shown in place of the rows when there are none. */
    empty?: ReactNode;
    /** Search and filters, drawn inside the card above the table. Usually a FilterBar. */
    toolbar?: ReactNode;
}

/** A table of rows with headings. Handles its own empty and loading states. */
export function Table<Row>({
    columns,
    rows,
    rowKey,
    loading,
    loadingLabel = 'Loading…',
    empty,
    toolbar,
}: TableProps<Row>) {
    return (
        /* The card is the container; the table inside it is open at the
           sides and square, closed only by a line above and below. */
        <div className="bg-card ring-card-line rounded-2xl p-5 shadow-xs ring-1">
            {toolbar && <div className="mb-4">{toolbar}</div>}
            <div className="border-table-line overflow-x-auto border-y">
                <table className="min-w-full">
                    {/* Quiet headings and a line between every column, so the
                    eye runs along a row and down a column without the
                    heading band competing with the data. */}
                    <thead className="bg-card border-table-line border-b">
                        <tr className="divide-table-line divide-x">
                            {columns.map((column) => (
                                <th
                                    key={column.key}
                                    scope="col"
                                    className={`text-muted-foreground px-4 py-3 text-sm font-normal whitespace-nowrap ${alignOf(column)}`}
                                >
                                    {column.header}
                                </th>
                            ))}
                        </tr>
                    </thead>

                    <tbody className="divide-table-line bg-card divide-y">
                        {loading ? (
                            <SkeletonRows columns={columns.length} label={loadingLabel} />
                        ) : rows.length === 0 ? (
                            <tr>
                                <td colSpan={columns.length} className="px-4 py-10 text-center">
                                    <p className="text-muted-foreground text-sm">
                                        {empty ?? 'Nothing to show yet.'}
                                    </p>
                                </td>
                            </tr>
                        ) : (
                            rows.map((row) => (
                                <tr
                                    key={rowKey(row)}
                                    className="divide-table-line hover:bg-muted-hover divide-x transition-colors"
                                >
                                    {columns.map((column) => (
                                        <td
                                            key={column.key}
                                            className={`text-foreground px-4 py-4 text-sm ${alignOf(column)} ${
                                                column.numeric ? 'tabular-nums' : ''
                                            }`}
                                        >
                                            {column.cell(row)}
                                        </td>
                                    ))}
                                </tr>
                            ))
                        )}
                    </tbody>
                </table>
            </div>
        </div>
    );
}

/**
 * The row of controls that narrows what a table shows. Passed to the table as
 * its `toolbar`, so it sits inside the same card rather than in a box of its own.
 */
export function FilterBar({ children }: { children: ReactNode }) {
    return <div className="flex flex-wrap items-center gap-3">{children}</div>;
}

/**
 * Placeholder bars standing in for rows while they load. Keeping the table's
 * shape means the page does not jump when the real rows arrive.
 *
 * The bars say nothing to a screen reader, so the label is announced instead.
 */
function SkeletonRows({ columns, label }: { columns: number; label: string }) {
    return (
        <>
            {[0, 1, 2].map((row) => (
                <tr key={row} className="divide-table-line divide-x">
                    {Array.from({ length: columns }).map((_, cell) => (
                        <td key={cell} className="px-4 py-4">
                            {/* The text colour at low opacity, so the bars are
                                dark on a light card and light on a dark one.
                                `bg-muted` resolves to the same colour as the
                                card itself, which made them invisible. */}
                            <span
                                className="bg-foreground/25 animate-skeleton block h-4 rounded-md"
                                style={{ animationDelay: `${row * 120}ms` }}
                            />
                            {row === 0 && cell === 0 && (
                                <span className="sr-only" role="status" aria-live="polite">
                                    {label}
                                </span>
                            )}
                        </td>
                    ))}
                </tr>
            ))}
        </>
    );
}
