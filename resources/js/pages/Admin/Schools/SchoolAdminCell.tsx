import { router } from '@inertiajs/react';
import { Badge, Button } from '@/components/ui';

/** How the school admin's newest invite ended up. */
type InviteState = 'sent' | 'accepted' | 'expired' | 'replaced';

export interface SchoolRow {
    id: number;
    name: string;
    prefix: string;
    host: string;
    url: string;
    logoUrl: string;
    status: string;
    statusLabel: string;
    createdAt: string | null;
    /** The school's own page, with its users. */
    showUrl: string;
    /** Who is running the school, or null while nobody has accepted. */
    admin: { name: string; email: string } | null;
    invite: { email: string; state: InviteState } | null;
    resendUrl: string;
}

const inviteLabels: Record<InviteState, { tone: 'success' | 'warning' | 'error' | 'neutral'; text: string }> = {
    sent: { tone: 'warning', text: 'Invite sent' },
    accepted: { tone: 'success', text: 'Invite accepted' },
    expired: { tone: 'error', text: 'Invite expired' },
    replaced: { tone: 'neutral', text: 'Invite replaced' },
};

/**
 * Who runs this school: their name once they have accepted, and until then
 * the address the invite went to with how that invite stands.
 */
export function SchoolAdminCell({ school }: { school: SchoolRow }) {
    if (school.admin) {
        return (
            <div className="min-w-0">
                <p className="text-foreground truncate font-medium">{school.admin.name}</p>
                <p className="text-muted-foreground truncate text-xs">{school.admin.email}</p>
            </div>
        );
    }

    if (!school.invite) {
        return <span className="text-muted-foreground text-sm">Not invited yet</span>;
    }

    const { tone, text } = inviteLabels[school.invite.state];

    return (
        <div className="min-w-0">
            <p className="text-foreground truncate text-sm">{school.invite.email}</p>
            <div className="mt-1">
                <Badge tone={tone}>{text}</Badge>
            </div>
        </div>
    );
}

/**
 * The row's invite action.
 *
 * Nothing is offered once someone has accepted: there is no one left to
 * invite, and a fresh link would only lead to a dead end for whoever opened
 * it. The wording changes with the link that is out there, so the Super Admin
 * can tell "the email is still live" from "there is nothing live to resend".
 */
export function InviteAction({ school }: { school: SchoolRow }) {
    if (school.admin) {
        return null;
    }

    return (
        <Button
            variant="secondary"
            size="sm"
            onClick={() => router.post(school.resendUrl, {}, { preserveScroll: true })}
        >
            {school.invite?.state === 'sent' ? 'Resend invite' : 'Send a new invite'}
        </Button>
    );
}
