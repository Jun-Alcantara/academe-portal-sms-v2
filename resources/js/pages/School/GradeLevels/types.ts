/**
 * What archiving a saved row would mean, worked out by the server: where to
 * post, why it is not allowed (or null), and what stays attached to it.
 */
export interface ArchiveProps {
    archive_url: string;
    archive_refusal: string | null;
    /** Ready to read out: "3 sections in 2026-2027". */
    attached: string[];
}

/** One grade level in use, as the Grade levels screen reads it. */
export interface GradeLevelProp extends ArchiveProps {
    id: number;
    name: string;
    /** Its place in the whole order, 1 to n across every group. */
    number: number;
}

/** One grade level group in use, with its levels in order. */
export interface GroupProp extends ArchiveProps {
    id: number;
    name: string;
    term_set_id: number | null;
    /**
     * The term set this group started the running year on, or null with no
     * running year. A change made on this screen leaves the running year on
     * this one.
     */
    running_term_set_id: number | null;
    /**
     * Whether the upcoming year has sections or price lists under it, so it
     * keeps asking for this group's term dates even once it is archived.
     */
    upcoming_keeps_terms: boolean;
    grade_levels: GradeLevelProp[];
}

/** An archived group, with the levels that come back when it is restored. */
export interface ArchivedGroupProp {
    id: number;
    name: string;
    grade_levels: string[];
    restore_url: string;
}

/** A grade level archived on its own. */
export interface ArchivedLevelProp {
    id: number;
    name: string;
    group_name: string;
    restore_url: string;
    /** Why it cannot come back yet (its group is archived), or null. */
    restore_refusal: string | null;
}

export interface TermSetOption {
    id: number;
    name: string;
}
