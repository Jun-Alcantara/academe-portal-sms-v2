import { Link } from '@inertiajs/react';
import { StatusDot, type Column, type StatusTone } from '@/components/ui';

export interface StudentRow {
    /** The yearly record's id: a student appears once per year. */
    id: number;
    number: string;
    /** Last name first, as the list is sorted. */
    name: string;
    gradeLevel: string;
    /** Null until the student is enrolled. */
    section: string | null;
    status: string;
    statusTone: StatusTone;
    url: string;
}

/**
 * The students list's columns: who, where they are placed, and where they
 * stand this year. Fees and history are on each student's page.
 */
export const columns: Column<StudentRow>[] = [
    {
        key: 'number',
        header: 'Student number',
        cell: (row) => <span className="tabular-nums whitespace-nowrap">{row.number}</span>,
    },
    {
        key: 'name',
        header: 'Name',
        cell: (row) => (
            <Link href={row.url} className="text-foreground font-medium hover:underline">
                {row.name}
            </Link>
        ),
    },
    { key: 'grade', header: 'Grade level', cell: (row) => row.gradeLevel },
    {
        key: 'section',
        header: 'Section',
        cell: (row) =>
            row.section ?? <span className="text-muted-foreground text-sm">Not yet</span>,
    },
    {
        key: 'status',
        header: 'Status',
        align: 'center',
        cell: (row) => <StatusDot tone={row.statusTone}>{row.status}</StatusDot>,
    },
];
