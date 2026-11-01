import { Link } from '@inertiajs/react';
import { Badge, Table, formatPeso, type Column } from '@/components/ui';
import type { BulkChargeStudent } from './types';

const columns: Column<BulkChargeStudent>[] = [
    {
        key: 'name',
        header: 'Student',
        cell: (row) => (
            <Link href={row.chargeUrl} className="text-primary font-medium hover:underline">
                {row.name}
            </Link>
        ),
    },
    {
        key: 'number',
        header: 'Student number',
        cell: (row) => <span className="whitespace-nowrap tabular-nums">{row.number ?? ''}</span>,
    },
    {
        key: 'place',
        header: 'Grade level and section',
        cell: (row) => [row.gradeLevel, row.section].filter(Boolean).join(' · '),
    },
    {
        key: 'state',
        header: 'Status',
        align: 'center',
        cell: (row) => <StateBadge student={row} />,
    },
];

/**
 * The students a bulk charge has reached, removed shares included. Each
 * name opens that student's charges, which is where one share is removed.
 */
export function ChargedStudents({ students }: { students: BulkChargeStudent[] }) {
    return (
        <Table
            columns={columns}
            rows={students}
            rowKey={(row) => String(row.id)}
            empty="Nobody has this charge right now."
        />
    );
}

/** Charged, paid towards, or taken off this student. */
function StateBadge({ student }: { student: BulkChargeStudent }) {
    if (student.state === 'removed') {
        return <Badge tone="neutral">Removed</Badge>;
    }

    return student.paid > 0 ? (
        <Badge tone="success">Paid {formatPeso(student.paid)}</Badge>
    ) : (
        <Badge tone="info">Charged</Badge>
    );
}
