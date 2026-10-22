import { newRow, toRows, type Row } from '../rows';
import type { Adviser, GradeLevel, SectionInput } from './types';

/** A section being edited: its name and who advises it. */
export interface SectionRowState extends Row {
    adviserId: number | null;
    /** The adviser the server last sent, so one deactivated since can still be shown. */
    savedAdviser: Adviser | null;
}

/** Sections being edited, kept per grade level so the screen can group them. */
export type RowsByLevel = Record<number, SectionRowState[]>;

/** A section the admin has just added, with nobody advising it yet. */
export function newSectionRow(): SectionRowState {
    return { ...newRow(), adviserId: null, savedAdviser: null };
}

/** The year's sections as the editor holds them, under each grade level in use. */
export function groupRows(gradeLevels: GradeLevel[], sections: SectionInput[]): RowsByLevel {
    return Object.fromEntries(
        gradeLevels.map((level) => {
            const own = sections.filter((section) => section.grade_level_id === level.id);

            return [
                level.id,
                toRows(own).map((row, index) => ({
                    ...row,
                    adviserId: own[index].adviser?.id ?? null,
                    savedAdviser: own[index].adviser,
                })),
            ];
        }),
    );
}
