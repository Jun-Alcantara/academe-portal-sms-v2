/** One staff member, as the staff screens draw them. */
export interface StaffRow {
    id: number;
    name: string;
    email: string;
    /** Their profile picture, or null when they have none and show initials. */
    avatarUrl: string | null;
    status: 'invited' | 'active' | 'deactivated';
    /** Invited, but every link they were sent has run out or been replaced. */
    inviteExpired: boolean;
    roleIds: number[];
    roleNames: string[];
    url: string;
}

/** A role in the school, and whether the person looking may give it. */
export interface RoleChoice {
    id: number;
    name: string;
    grantable: boolean;
    /** Why it cannot be given, when it cannot. */
    reason: string | null;
}

/** One line of a staff member's history. */
export interface HistoryEntry {
    id: number;
    action: string;
    actor: string;
    summary: string | null;
    at: string;
}
