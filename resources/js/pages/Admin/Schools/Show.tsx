import { Head } from '@inertiajs/react';
import { useState } from 'react';
import { Badge, Breadcrumb, Button, openOverlay, usePrelineInit } from '@/components/ui';
import { AdminShell } from '../AdminShell';
import { ADD_USER_MODAL, AddUserModal } from './AddUserModal';
import { SchoolUsersTable, type SchoolUser } from './SchoolUsersTable';
import { SET_PASSWORD_MODAL, SetPasswordModal } from './SetPasswordModal';

interface ShowProps {
    school: {
        name: string;
        prefix: string;
        host: string;
        url: string;
        logoUrl: string;
        status: string;
        statusLabel: string;
    };
    users: SchoolUser[];
    roles: { id: number; name: string }[];
    addUserUrl: string;
    backUrl: string;
    dashboardUrl: string;
    logoutUrl: string;
}

/**
 * One school, seen by the Super Admin: everyone who works there and their
 * roles, with a way to add someone and to set a joined person's password.
 */
export default function Show({ school, users, roles, addUserUrl, backUrl, dashboardUrl, logoutUrl }: ShowProps) {
    const [passwordFor, setPasswordFor] = useState<SchoolUser | null>(null);

    // The modals are Preline overlays, which only work once Preline has seen them.
    usePrelineInit();

    return (
        <AdminShell dashboardUrl={dashboardUrl} logoutUrl={logoutUrl}>
            <Head title={school.name} />

            <Breadcrumb crumbs={[{ label: 'Schools', href: backUrl }, { label: school.name }]} />

            <div className="mt-3 flex flex-wrap items-center justify-between gap-3">
                <div className="flex items-center gap-x-3">
                    <img src={school.logoUrl} alt="" className="bg-muted size-12 shrink-0 rounded object-cover" />
                    <div className="min-w-0">
                        <h1 className="text-foreground text-xl font-semibold">{school.name}</h1>
                        <div className="mt-1 flex flex-wrap items-center gap-2 text-sm">
                            <a href={school.url} className="text-primary hover:underline" target="_blank" rel="noreferrer">
                                {school.host}
                            </a>
                            <Badge tone={school.status === 'active' ? 'success' : 'warning'}>{school.statusLabel}</Badge>
                        </div>
                    </div>
                </div>

                <Button onClick={() => openOverlay(ADD_USER_MODAL)}>Add a user</Button>
            </div>

            <h2 className="text-foreground mt-8 text-base font-semibold">Users</h2>
            <div className="mt-3">
                <SchoolUsersTable
                    users={users}
                    onSetPassword={(user) => {
                        setPasswordFor(user);
                        openOverlay(SET_PASSWORD_MODAL);
                    }}
                />
            </div>

            <AddUserModal roles={roles} submitUrl={addUserUrl} />
            <SetPasswordModal user={passwordFor} />
        </AdminShell>
    );
}
