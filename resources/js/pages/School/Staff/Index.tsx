import { Head, router, usePage } from '@inertiajs/react';
import { Alert, Avatar, Badge, Button, Table, type Column } from '@/components/ui';
import { SchoolShell } from '../SchoolShell';
import { StaffStatusBadge } from './StaffStatusBadge';
import type { StaffRow } from './types';

interface IndexProps {
    staff: StaffRow[];
    inviteUrl: string;
    logoutUrl: string;
}

/**
 * Everyone who works at the school, their roles, and whether they can sign
 * in. Nobody is ever removed from this list — a deactivated account stays,
 * because its name is on everything it did.
 */
export default function Index({ staff, inviteUrl, logoutUrl }: IndexProps) {
    const status = usePage().props.flash.status;

    const columns: Column<StaffRow>[] = [
        {
            key: 'name',
            header: 'Name',
            cell: (person) => (
                <div className="flex min-w-0 items-center gap-3">
                    <Avatar name={person.name} src={person.avatarUrl} size="sm" />
                    <div className="min-w-0">
                        <p className="text-foreground truncate font-medium">{person.name}</p>
                        <p className="text-muted-foreground truncate text-xs">{person.email}</p>
                    </div>
                </div>
            ),
        },
        {
            key: 'roles',
            header: 'Roles',
            cell: (person) => (
                <div className="flex flex-wrap gap-1">
                    {person.roleNames.map((role) => (
                        <Badge key={role}>{role}</Badge>
                    ))}
                </div>
            ),
        },
        {
            key: 'status',
            header: 'Status',
            cell: (person) => <StaffStatusBadge staff={person} />,
        },
        {
            key: 'actions',
            header: <span className="sr-only">Actions</span>,
            numeric: true,
            cell: (person) => (
                <Button variant="secondary" size="sm" onClick={() => router.visit(person.url)}>
                    Manage
                </Button>
            ),
        },
    ];

    return (
        <SchoolShell logoutUrl={logoutUrl}>
            <Head title="Staff" />

            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="text-foreground text-xl font-semibold">Staff</h1>
                    <p className="text-muted-foreground mt-1 text-sm">
                        Everyone who works at your school, and what they can do.
                    </p>
                </div>

                <Button onClick={() => router.visit(inviteUrl)}>Invite staff</Button>
            </div>

            {status && (
                <div className="mt-4">
                    <Alert tone="success" title={status} />
                </div>
            )}

            <div className="mt-6">
                <Table
                    columns={columns}
                    rows={staff}
                    rowKey={(person) => String(person.id)}
                    empty="Nobody has been invited yet."
                />
            </div>
        </SchoolShell>
    );
}
