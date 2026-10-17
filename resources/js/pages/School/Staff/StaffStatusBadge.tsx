import { Badge } from '@/components/ui';
import type { StaffRow } from './types';

/**
 * Where a staff member's account stands: still to join, able to sign in, or
 * switched off. An invite that has run out says so, because the fix — resend
 * it — is different from waiting.
 */
export function StaffStatusBadge({ staff }: { staff: StaffRow }) {
    if (staff.status === 'deactivated') {
        return <Badge tone="neutral">Deactivated</Badge>;
    }

    if (staff.status === 'invited') {
        return staff.inviteExpired ? (
            <Badge tone="error">Invite expired</Badge>
        ) : (
            <Badge tone="warning">Invited</Badge>
        );
    }

    return <Badge tone="success">Active</Badge>;
}
