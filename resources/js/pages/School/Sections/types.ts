import type { GradeLevel, SectionInput as WizardSectionInput } from '../SectionEditor';

export type { GradeLevel };

/** The school year on screen, and whether it may still be changed. */
export interface ShownYear {
    id: number;
    name: string;
    status: 'upcoming' | 'active' | 'closed';
    statusLabel: string;
    allowsChanges: boolean;
}

/** Someone the school's staff list offers as an adviser. */
export interface AdviserOption {
    id: number;
    name: string;
    /** Invited, and has not chosen a password yet. */
    invited: boolean;
}

/** A section's adviser. Deactivated people stay named, so a past year still says who advised. */
export interface Adviser {
    id: number;
    name: string;
    deactivated: boolean;
}

/** A section as the server sends it, with its adviser. */
export interface SectionInput extends WizardSectionInput {
    adviser: Adviser | null;
    /** How many students it is meant to hold, or null for no limit. */
    seats: number | null;
}

/** One of the running year's sections, offered as a starting point for an empty upcoming year. */
export interface OfferedSection {
    grade_level_id: number;
    name: string;
    adviser: Adviser | null;
    seats: number | null;
}

/** The running year's sections, offered to an upcoming year that has none. */
export interface CopyOffer {
    fromYearName: string;
    sections: OfferedSection[];
}

/** A grade level with the sections it has in the year on screen, for reading only. */
export interface LevelWithSections {
    id: number;
    name: string;
    sections: { id: number; name: string; adviser: Adviser | null; seats: number | null }[];
}

/**
 * One section as posted back: the screen's picture of the year, row by row.
 * A type rather than an interface, so Inertia accepts it as form data.
 */
export type SectionPayload = {
    id: number | null;
    grade_level_id: number;
    name: string;
    adviser_id: number | null;
    seats: number | null;
};
