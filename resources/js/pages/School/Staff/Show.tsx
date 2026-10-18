import { Head, usePage } from '@inertiajs/react';
import { ActivityList, Alert, Breadcrumb, Card } from '@/components/ui';
import { SchoolShell } from '../SchoolShell';
import { StaffAccessCard } from './StaffAccessCard';
import { StaffDetailsCard } from './StaffDetailsCard';
import { StaffRolesCard } from './StaffRolesCard';
import { StaffStatusBadge } from './StaffStatusBadge';
import type { HistoryEntry, RoleChoice, StaffRow } from './types';

interface ShowProps {
    staff: StaffRow;
    roles: RoleChoice[];
    history: HistoryEntry[];
    can: { manage: boolean; deactivate: boolean; reactivate: boolean; resend: boolean };
    updateUrl: string;
    rolesUrl: string;
    resendUrl: string;
    deactivateUrl: string;
    reactivateUrl: string;
    backUrl: string;
    logoutUrl: string;
}

/**
 * One staff member: their details, their roles, whether they can sign in,
 * and the record of every change made to them and by whom.
 */
export default function Show(props: ShowProps) {
    const { staff, history, can, backUrl, logoutUrl } = props;
    const status = usePage().props.flash.status;

    return (
        <SchoolShell logoutUrl={logoutUrl}>
            <Head title={staff.name} />

            <Breadcrumb crumbs={[{ label: 'Staff', href: backUrl }, { label: staff.name }]} />

            <div className="mt-3 flex flex-wrap items-center gap-3">
                <h1 className="text-foreground text-xl font-semibold">{staff.name}</h1>
                <StaffStatusBadge staff={staff} />
            </div>
            <p className="text-muted-foreground mt-1 text-sm">{staff.email}</p>

            {status && (
                <div className="mt-4">
                    <Alert tone="success" title={status} />
                </div>
            )}

            {/* Keyed on the saved values, so a save that changed them puts
                the forms back in step with what the server now holds. */}
            <div className="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
                <div className="space-y-6">
                    <StaffDetailsCard
                        key={`${staff.name}|${staff.email}`}
                        staff={staff}
                        submitUrl={props.updateUrl}
                        editable={can.manage}
                    />
                    <StaffRolesCard
                        key={staff.roleIds.join(',')}
                        staff={staff}
                        roles={props.roles}
                        submitUrl={props.rolesUrl}
                        editable={can.manage}
                    />
                </div>

                <div className="space-y-6">
                    <StaffAccessCard
                        staff={staff}
                        can={can}
                        resendUrl={props.resendUrl}
                        deactivateUrl={props.deactivateUrl}
                        reactivateUrl={props.reactivateUrl}
                    />

                    <Card title="History">
                        <ActivityList
                            items={history.map((entry) => ({
                                id: entry.id,
                                title: entry.action,
                                actor: entry.actor,
                                at: entry.at,
                                body: entry.summary,
                            }))}
                            empty="No changes have been recorded."
                        />
                    </Card>
                </div>
            </div>
        </SchoolShell>
    );
}
