import { Head, router, usePage } from '@inertiajs/react';
import { Alert, Badge, Button, Table, type Column } from '@/components/ui';
import { AdminShell } from '../AdminShell';

interface SchoolRow {
    id: number;
    name: string;
    prefix: string;
    host: string;
    url: string;
    logoUrl: string;
    status: string;
    statusLabel: string;
    createdAt: string | null;
    hasOutstandingInvite: boolean;
    resendUrl: string;
}

interface IndexProps {
    schools: SchoolRow[];
    createUrl: string;
    dashboardUrl: string;
    logoutUrl: string;
}

/**
 * Every school in the system, and the way to add one.
 *
 * This is the Super Admin's landing screen. Until a school exists there is
 * nothing else for the account that sits above all of them to do.
 */
export default function Index({ schools, createUrl, dashboardUrl, logoutUrl }: IndexProps) {
    const status = usePage().props.flash.status;

    const columns: Column<SchoolRow>[] = [
        {
            key: 'name',
            header: 'School',
            cell: (school) => (
                <div className="flex items-center gap-x-3">
                    <img
                        src={school.logoUrl}
                        alt=""
                        className="bg-muted size-8 shrink-0 rounded object-cover"
                    />
                    <div className="min-w-0">
                        <p className="text-foreground truncate font-medium">{school.name}</p>
                        <p className="text-muted-foreground text-xs">{school.prefix}</p>
                    </div>
                </div>
            ),
        },
        {
            key: 'host',
            header: 'Web address',
            cell: (school) => (
                <a
                    href={school.url}
                    className="text-primary text-sm hover:underline"
                    target="_blank"
                    rel="noreferrer"
                >
                    {school.host}
                </a>
            ),
        },
        {
            key: 'status',
            header: 'Status',
            cell: (school) => (
                <Badge tone={school.status === 'active' ? 'success' : 'warning'}>
                    {school.statusLabel}
                </Badge>
            ),
        },
        {
            key: 'created',
            header: 'Created',
            cell: (school) => (
                <span className="text-muted-foreground text-sm">{school.createdAt ?? '—'}</span>
            ),
        },
        {
            key: 'actions',
            header: <span className="sr-only">Actions</span>,
            numeric: true,
            cell: (school) => (
                <Button
                    variant="secondary"
                    size="sm"
                    onClick={() => router.post(school.resendUrl, {}, { preserveScroll: true })}
                >
                    {/* Before anyone accepts, resending is the only thing a
                        row can usefully offer — the Super Admin never typed
                        a name, so there is no person here to show yet. */}
                    {school.hasOutstandingInvite ? 'Resend invite' : 'Send a new invite'}
                </Button>
            ),
        },
    ];

    return (
        <AdminShell dashboardUrl={dashboardUrl} logoutUrl={logoutUrl}>
            <Head title="Schools" />

            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="text-foreground text-xl font-semibold">Schools</h1>
                    <p className="text-muted-foreground mt-1 text-sm">
                        Every school in the system, and how far each has got.
                    </p>
                </div>

                <Button onClick={() => router.visit(createUrl)}>Create a school</Button>
            </div>

            {status && (
                <div className="mt-4">
                    <Alert tone="success" title={status} />
                </div>
            )}

            <div className="mt-6">
                <Table
                    columns={columns}
                    rows={schools}
                    rowKey={(school) => String(school.id)}
                    empty="No schools yet. Create the first one to get started."
                />
            </div>
        </AdminShell>
    );
}
