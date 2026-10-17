import type { ReactNode } from 'react';

export interface Column<Row> {
    key: string;
    header: ReactNode;
    /** Pulls the cell's contents out of a row. */
    cell: (row: Row) => ReactNode;
    /** Right-align, for money and counts. */
    numeric?: boolean;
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
}

/** A table of rows with headings. Handles its own empty and loading states. */
export function Table<Row>({
    columns,
    rows,
    rowKey,
    loading,
    loadingLabel = 'Loading…',
    empty,
}: TableProps<Row>) {
    return (
        <div className="ring-card-line overflow-x-auto rounded-xl ring-1">
            <table className="min-w-full">
                <thead className="bg-primary">
                    <tr>
                        {columns.map((column) => (
                            <th
                                key={column.key}
                                scope="col"
                                className={`text-primary-foreground px-4 py-2.5 text-xs font-semibold tracking-wide uppercase ${
                                    column.numeric ? 'text-end' : 'text-start'
                                }`}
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
                            <tr key={rowKey(row)} className="hover:bg-muted-hover transition-colors">
                                {columns.map((column) => (
                                    <td
                                        key={column.key}
                                        className={`text-foreground px-4 py-3 text-sm ${
                                            column.numeric ? 'text-end tabular-nums' : 'text-start'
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
    );
}


/** The row of controls that sits above a table and narrows what it shows. */
export function FilterBar({ children }: { children: ReactNode }) {
    return (
        <div className="bg-card ring-card-line mb-3 flex flex-wrap items-end gap-3 rounded-xl p-3 ring-1">
            {children}
        </div>
    );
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
                <tr key={row}>
                    {Array.from({ length: columns }).map((_, cell) => (
                        <td key={cell} className="px-4 py-3">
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
