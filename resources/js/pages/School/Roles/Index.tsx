import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { Alert, Badge, Button, openOverlay, SearchInput, Table, type Column } from '@/components/ui';
import { SchoolShell } from '../SchoolShell';
import { RoleCanDoModal, type CanDoGroup } from './RoleCanDoModal';

const CAN_DO_ID = 'role-can-do';

interface RoleRow {
    id: number;
    name: string;
    isAdmin: boolean;
    permissionCount: number;
    staffCount: number;
    /** What it allows, grouped. Empty for School Admin, which allows everything. */
    canDo: CanDoGroup[];
    editUrl: string;
}

interface IndexProps {
    roles: RoleRow[];
    permissionTotal: number;
    /** The School Admin has said these roles work, or has changed them. */
    checked: boolean;
    /** Opened from the dashboard's Getting started list, so the button leads back there. */
    fromGettingStarted: boolean;
    checkedUrl: string;
    createUrl: string;
    logoutUrl: string;
}

/**
 * The school's roles, and how much each one allows.
 *
 * School Admin is listed with the rest but cannot be opened: it always holds
 * everything, which is what keeps a school from locking itself out.
 */
export default function Index({
    roles,
    permissionTotal,
    checked,
    fromGettingStarted,
    checkedUrl,
    createUrl,
    logoutUrl,
}: IndexProps) {
    const [search, setSearch] = useState('');
    const [opened, setOpened] = useState<RoleRow | null>(null);

    const showCanDo = (role: RoleRow) => {
        setOpened(role);
        openOverlay(CAN_DO_ID);
    };

    /* A school has a handful of roles, all already on the page, so they are
       narrowed right here rather than asked of the server. Every word typed
       has to appear in the name, in any order. */
    const words = search.toLowerCase().split(/\s+/).filter(Boolean);
    const shown = roles.filter((role) => words.every((word) => role.name.toLowerCase().includes(word)));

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
                    <div className="inline-flex items-center gap-2">
                        <Button variant="ghost-primary" size="sm" onClick={() => showCanDo(role)}>
                            What this role can do?
                        </Button>
                        <Button variant="secondary" size="sm" onClick={() => router.visit(role.editUrl)}>
                            Edit
                        </Button>
                    </div>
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
                        What each kind of staff member is allowed to do. Someone with several roles can do everything
                        any of them allows.
                    </p>
                </div>

                <Button onClick={() => router.visit(createUrl)}>New role</Button>
            </div>

            {/* Until the roles are settled, say what is already here, since
                inviting staff is next and every invite asks for roles. Opened
                from Getting started it stays, as the way back there. */}
            {(!checked || fromGettingStarted) && (
                <div className="mt-6">
                    <Alert tone="info" title="Check these roles before you invite your staff">
                        <p>
                            Registrar, Cashier and Teacher are ready to use. Use them as they are, change one with Edit,
                            or add your own with New role.
                        </p>
                        <div className="mt-3">
                            <Button size="sm" onClick={() => router.post(checkedUrl)}>
                                These roles work for us
                            </Button>
                        </div>
                    </Alert>
                </div>
            )}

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
            <RoleCanDoModal id={CAN_DO_ID} role={opened} />
        </SchoolShell>
    );
}
