import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { Badge, Button, SearchInput, Table, type Column } from '@/components/ui';
import { SchoolShell } from '../SchoolShell';

interface RoleRow {
    id: number;
    name: string;
    isAdmin: boolean;
    permissionCount: number;
    staffCount: number;
    editUrl: string;
}

interface IndexProps {
    roles: RoleRow[];
    permissionTotal: number;
    createUrl: string;
    logoutUrl: string;
}

/**
 * The school's roles, and how much each one allows.
 *
 * School Admin is listed with the rest but cannot be opened: it always holds
 * everything, which is what keeps a school from locking itself out.
 */
export default function Index({ roles, permissionTotal, createUrl, logoutUrl }: IndexProps) {
    const [search, setSearch] = useState('');

    /* A school has a handful of roles, all already on the page, so they are
       narrowed right here rather than asked of the server. Every word typed
       has to appear in the name, in any order. */
    const words = search.toLowerCase().split(/\s+/).filter(Boolean);
    const shown = roles.filter((role) =>
        words.every((word) => role.name.toLowerCase().includes(word)),
    );

    const columns: Column<RoleRow>[] = [
        {
            key: 'name',
            header: 'Role',
            cell: (role) => <span className="text-foreground font-medium">{role.name}</span>,
        },
        {
            key: 'permissions',
            header: 'Can do',
            cell: (role) =>
                role.isAdmin ? (
                    <Badge tone="info">Everything, always</Badge>
                ) : (
                    <span className="text-muted-foreground text-sm">
                        {role.permissionCount} of {permissionTotal} things
                    </span>
                ),
        },
        {
            key: 'staff',
            header: 'Staff',
            numeric: true,
            cell: (role) => role.staffCount,
        },
        {
            key: 'actions',
            header: <span className="sr-only">Actions</span>,
            numeric: true,
            cell: (role) =>
                role.isAdmin ? (
                    <span className="text-muted-foreground text-xs">Cannot be changed</span>
                ) : (
                    <Button
                        variant="secondary"
                        size="sm"
                        onClick={() => router.visit(role.editUrl)}
                    >
                        Edit
                    </Button>
                ),
        },
    ];

    return (
        <SchoolShell logoutUrl={logoutUrl}>
            <Head title="Roles" />

            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="text-foreground text-xl font-semibold">Roles</h1>
                    <p className="text-muted-foreground mt-1 text-sm">
                        What each kind of staff member is allowed to do. Someone with several roles
                        can do everything any of them allows.
                    </p>
                </div>

                <Button onClick={() => router.visit(createUrl)}>New role</Button>
            </div>

            <div className="mt-6">
                <Table
                    toolbar={
                        <SearchInput
                            aria-label="Search roles"
                            placeholder="Search roles"
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                        />
                    }
                    columns={columns}
                    rows={shown}
                    rowKey={(role) => String(role.id)}
                    empty="No role matches that."
                />
            </div>
        </SchoolShell>
    );
}
