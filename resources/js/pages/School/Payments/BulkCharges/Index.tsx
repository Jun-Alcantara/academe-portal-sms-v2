import { Head, Link } from '@inertiajs/react';
import { ButtonLink, Table, formatPeso, type Column } from '@/components/ui';
import { SchoolShell } from '../../SchoolShell';
import type { BulkChargeRow } from './types';

interface IndexProps {
    bulkCharges: BulkChargeRow[];
    createUrl: string;
    logoutUrl: string;
}

const columns: Column<BulkChargeRow>[] = [
    {
        key: 'label',
        header: 'Charge',
        cell: (row) => (
            <Link href={row.url} className="text-primary font-medium hover:underline">
                {row.label}
            </Link>
        ),
    },
    { key: 'year', header: 'School year', cell: (row) => row.schoolYear },
    { key: 'target', header: 'Charged to', cell: (row) => row.target },
    { key: 'amount', header: 'Amount', numeric: true, cell: (row) => formatPeso(row.amount) },
    {
        key: 'due',
        header: 'Due',
        cell: (row) => <span className="whitespace-nowrap">{row.dueOn}</span>,
    },
    { key: 'charged', header: 'Students', numeric: true, cell: (row) => row.charged },
    {
        key: 'created',
        header: 'Added',
        cell: (row) => (
            <>
                <span className="block">{row.createdBy}</span>
                <span className="text-muted-foreground text-xs">{row.createdOn}</span>
            </>
        ),
    },
];

/**
 * Every charge given to many students at once, newest first. Opening one
 * shows who has it, and adds anyone who enrolled after it was applied.
 */
export default function Index({ bulkCharges, createUrl, logoutUrl }: IndexProps) {
    return (
        <SchoolShell logoutUrl={logoutUrl}>
            <Head title="Bulk charges" />

            <div className="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 className="text-foreground text-xl font-semibold">Bulk charges</h1>
                    <p className="text-muted-foreground mt-1 text-sm">
                        One charge for the whole school, chosen grade levels or chosen sections.
                    </p>
                </div>
                <ButtonLink href={createUrl}>New bulk charge</ButtonLink>
            </div>

            <div className="mt-6">
                <Table
                    columns={columns}
                    rows={bulkCharges}
                    rowKey={(row) => String(row.id)}
                    empty="No bulk charges yet. A field trip for a grade level is a good first one."
                />
            </div>
        </SchoolShell>
    );
}
