import type { GradeLevel, SectionInput } from '../SectionEditor';

export type { GradeLevel, SectionInput };

/** The school year on screen, and whether it may still be changed. */
export interface ShownYear {
    id: number;
    name: string;
    status: 'upcoming' | 'active' | 'closed';
    statusLabel: string;
    allowsChanges: boolean;
}

/** A grade level with the sections it has in the year on screen, for reading only. */
export interface LevelWithSections {
    id: number;
    name: string;
    sections: { id: number; name: string }[];
}

/**
 * One section as posted back: the screen's picture of the year, row by row.
 * A type rather than an interface, so Inertia accepts it as form data.
 */
export type SectionPayload = {
    id: number | null;
    grade_level_id: number;
    name: string;
};
