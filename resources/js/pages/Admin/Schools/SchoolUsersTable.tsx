import { router } from '@inertiajs/react';
import { Avatar, Badge, Button, Table, type Column } from '@/components/ui';

/** One person at the school, as the Super Admin's school page shows them. */
export interface SchoolUser {
    id: number;
    name: string;
    email: string;
    avatarUrl: string | null;
    status: 'invited' | 'active' | 'deactivated';
    roleNames: string[];
    /** Null until they have joined: there is no password to replace yet. */
    passwordUrl: string | null;
    /** Null unless they could sign in themselves: joined and not deactivated. */
    loginAsUrl: string | null;
}

const statuses: Record<SchoolUser['status'], { tone: 'success' | 'warning' | 'neutral'; text: string }> = {
    active: { tone: 'success', text: 'Active' },
    invited: { tone: 'warning', text: 'Invited' },
    deactivated: { tone: 'neutral', text: 'Deactivated' },
};

interface SchoolUsersTableProps {
    users: SchoolUser[];
    onSetPassword: (user: SchoolUser) => void;
}

/** Everyone who works at the school, their roles, and where their account stands. */
export function SchoolUsersTable({ users, onSetPassword }: SchoolUsersTableProps) {
    const columns: Column<SchoolUser>[] = [
        {
            key: 'name',
            header: 'Name',
            cell: (user) => (
                <div className="flex items-center gap-x-3">
                    <Avatar name={user.name} src={user.avatarUrl} size="sm" />
                    <div className="min-w-0">
                        <p className="text-foreground truncate font-medium">{user.name}</p>
                        <p className="text-muted-foreground truncate text-xs">{user.email}</p>
                    </div>
                </div>
            ),
        },
        {
            key: 'roles',
            header: 'Roles',
            cell: (user) => (
                <div className="flex flex-wrap gap-1">
                    {user.roleNames.length === 0 ? (
                        <span className="text-muted-foreground text-sm">No roles</span>
                    ) : (
                        user.roleNames.map((name) => <Badge key={name}>{name}</Badge>)
                    )}
                </div>
            ),
        },
        {
            key: 'status',
            header: 'Status',
            cell: (user) => <Badge tone={statuses[user.status].tone}>{statuses[user.status].text}</Badge>,
        },
        {
            key: 'actions',
            header: <span className="sr-only">Actions</span>,
            numeric: true,
            cell: (user) => (
                <div className="flex justify-end gap-2">
                    {user.loginAsUrl && (
                        <Button variant="secondary" size="sm" onClick={() => router.post(user.loginAsUrl!)}>
                            Log in as
                        </Button>
                    )}
                    {user.passwordUrl && (
                        <Button variant="secondary" size="sm" onClick={() => onSetPassword(user)}>
                            Set password
                        </Button>
                    )}
                </div>
            ),
        },
    ];

    return (
        <Table
            columns={columns}
            rows={users}
            rowKey={(user) => String(user.id)}
            empty="Nobody works at this school yet."
        />
    );
}
