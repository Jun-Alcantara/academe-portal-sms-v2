import { Badge, Button, Table, type Column } from '@/components/ui';
import { CloseSchoolYear } from './CloseSchoolYear';
import { RemoveSchoolYear } from './RemoveSchoolYear';
import type { SchoolYearRow } from './types';

const tones = {
    upcoming: 'info',
    active: 'success',
    closed: 'neutral',
} as const;

/**
 * Every school year the school has, newest first.
 *
 * What can be done to each depends on where it sits in its life, so the
 * actions column is the only place that differs: the running year can be
 * closed, a year not yet started can be removed, and a closed one can only
 * be read.
 */
export function SchoolYearList({
    schoolYears,
    successorName,
    onEdit,
}: {
    schoolYears: SchoolYearRow[];
    /** The year waiting to take over, named for the closing message. */
    successorName: string | null;
    onEdit: (schoolYear: SchoolYearRow) => void;
}) {
    const columns: Column<SchoolYearRow>[] = [
        {
            key: 'name',
            header: 'School year',
            cell: (row) => (
                <span className="flex items-center gap-x-2">
                    <span className="text-foreground font-medium">{row.name}</span>
                    {row.isUnfinished && <Badge tone="warning">Term dates missing</Badge>}
                </span>
            ),
        },
        {
            key: 'runs',
            header: 'Runs from',
            cell: (row) => (
                <span className="text-muted-foreground">
                    {formatDay(row.starts_on)} – {formatDay(row.ends_on)}
                </span>
            ),
        },
        {
            key: 'status',
            header: 'Status',
            cell: (row) => <Badge tone={tones[row.status]}>{row.statusLabel}</Badge>,
        },
        {
            key: 'actions',
            header: <span className="sr-only">Actions</span>,
            cell: (row) => <RowActions row={row} successorName={successorName} onEdit={onEdit} />,
        },
    ];

    return (
        <Table
            columns={columns}
            rows={schoolYears}
            rowKey={(row) => String(row.id)}
            empty="No school years yet."
        />
    );
}

/** What this school year can have done to it, and nothing it cannot. */
function RowActions({
    row,
    successorName,
    onEdit,
}: {
    row: SchoolYearRow;
    successorName: string | null;
    onEdit: (schoolYear: SchoolYearRow) => void;
}) {
    if (row.status === 'closed') {
        return <span className="text-muted-foreground text-sm">Settled</span>;
    }

    return (
        <span className="flex items-center justify-end gap-x-2">
            <Button type="button" variant="secondary" size="sm" onClick={() => onEdit(row)}>
                Edit
            </Button>

            {row.status === 'active' && (
                <CloseSchoolYear
                    id={`close-year-${row.id}`}
                    name={row.name}
                    successorName={successorName}
                    url={row.closeUrl}
                />
            )}

            {row.status === 'upcoming' && (
                <RemoveSchoolYear
                    id={`remove-year-${row.id}`}
                    name={row.name}
                    sectionCount={row.sectionCount}
                    dueDateCount={row.dueDateCount}
                    url={row.removeUrl}
                />
            )}
        </span>
    );
}

/** A date as a school reads it, e.g. "2 Jun 2026". */
function formatDay(date: string): string {
    return new Date(`${date}T00:00:00`).toLocaleDateString(undefined, {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
}
