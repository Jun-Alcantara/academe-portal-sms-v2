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
    /** Shows skeleton rows instead of the real ones. */
    loading?: boolean;
    /** Shown in place of the rows when there are none. */
    empty?: ReactNode;
}

/** A table of rows with headings. Handles its own empty and loading states. */
export function Table<Row>({ columns, rows, rowKey, loading, empty }: TableProps<Row>) {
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
                        <SkeletonRows columns={columns.length} />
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

function SkeletonRows({ columns }: { columns: number }) {
    return (
        <>
            {[0, 1, 2].map((row) => (
                <tr key={row}>
                    {Array.from({ length: columns }).map((_, cell) => (
                        <td key={cell} className="px-4 py-3">
                            <span className="bg-muted block h-4 animate-pulse rounded-sm" />
                        </td>
                    ))}
                </tr>
            ))}
        </>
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
