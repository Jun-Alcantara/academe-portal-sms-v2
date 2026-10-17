import { router } from '@inertiajs/react';
import { Button, Card, Modal } from '@/components/ui';
import type { StaffRow } from './types';

interface StaffAccessCardProps {
    staff: StaffRow;
    can: { manage: boolean; deactivate: boolean; reactivate: boolean; resend: boolean };
    resendUrl: string;
    deactivateUrl: string;
    reactivateUrl: string;
}

const post = (url: string) => router.post(url, {}, { preserveScroll: true });

/**
 * Whether this person can sign in, and the ways to change that.
 *
 * There is no delete. A deactivated account cannot sign in, but its name
 * stays on everything it did, and it can be switched back on.
 */
export function StaffAccessCard({
    staff,
    can,
    resendUrl,
    deactivateUrl,
    reactivateUrl,
}: StaffAccessCardProps) {
    return (
        <Card title="Access" description={describe(staff)}>
            <div className="flex flex-wrap gap-2">
                {can.resend && (
                    <Button variant="secondary" size="sm" onClick={() => post(resendUrl)}>
                        Resend invite
                    </Button>
                )}

                {can.reactivate && (
                    <Button variant="secondary" size="sm" onClick={() => post(reactivateUrl)}>
                        Reactivate
                    </Button>
                )}

                {can.deactivate && (
                    <Button variant="ghost-destructive" size="sm" data-hs-overlay="#deactivate-staff">
                        Deactivate
                    </Button>
                )}

                {!can.resend && !can.reactivate && !can.deactivate && (
                    <p className="text-muted-foreground text-sm">{whyNothing(can.manage)}</p>
                )}
            </div>

            <Modal
                id="deactivate-staff"
                title={`Deactivate ${staff.name}?`}
                description="They will be signed out and will not be able to sign in. Their name stays on everything they did, and you can reactivate them later."
                footer={
                    <>
                        <Button variant="secondary" data-hs-overlay="#deactivate-staff">
                            Cancel
                        </Button>
                        <Button
                            variant="destructive"
                            data-hs-overlay="#deactivate-staff"
                            onClick={() => post(deactivateUrl)}
                        >
                            Deactivate
                        </Button>
                    </>
                }
            />
        </Card>
    );
}

function describe(staff: StaffRow): string {
    if (staff.status === 'deactivated') {
        return 'Deactivated. They cannot sign in.';
    }

    if (staff.status === 'invited') {
        return staff.inviteExpired
            ? 'Their invite no longer works. Resend it so they can join.'
            : 'Invited. They have not chosen a password yet.';
    }

    return 'Active. They can sign in.';
}

function whyNothing(canManage: boolean): string {
    return canManage
        ? 'There is nothing to change here. You cannot deactivate yourself, or the only School Admin.'
        : 'Only a School Admin can change someone who can do things you cannot.';
}
