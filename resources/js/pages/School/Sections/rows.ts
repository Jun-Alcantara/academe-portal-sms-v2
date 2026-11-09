import { newRow, toRows, type Row } from '../rows';
import type { Adviser, GradeLevel, OfferedSection, SectionInput } from './types';

/** A section being edited: its name, who advises it, and how many seats it has. */
export interface SectionRowState extends Row {
    adviserId: number | null;
    /** As typed. Blank means no limit. */
    seats: string;
    /** The adviser the server last sent, so one deactivated since can still be shown. */
    savedAdviser: Adviser | null;
    /** Copied in from the running year's offer, not yet saved. Only these can be unticked. */
    offered: boolean;
    /** An offered row that is unticked is left out of the save. */
    ticked: boolean;
}

/** Sections being edited, kept per grade level so the screen can group them. */
export type RowsByLevel = Record<number, SectionRowState[]>;

/** A section the admin has just added, with nobody advising it yet. */
export function newSectionRow(): SectionRowState {
    return {
        ...newRow(),
        adviserId: null,
        seats: '',
        savedAdviser: null,
        offered: false,
        ticked: true,
    };
}

/** Seats as the box holds them: blank for no limit. */
function seatsText(seats: number | null): string {
    return seats === null ? '' : String(seats);
}

/** A section copied from the running year, ticked, to be saved as a new one. */
function offeredRow(offered: OfferedSection): SectionRowState {
    return {
        ...newRow(offered.name),
        adviserId: offered.adviser?.id ?? null,
        seats: seatsText(offered.seats),
        savedAdviser: null,
        offered: true,
        ticked: true,
    };
}

/**
 * The year's sections as the editor holds them, under each grade level in
 * use, with the offered copies after any the year already has.
 */
export function groupRows(
    gradeLevels: GradeLevel[],
    sections: SectionInput[],
    offer: OfferedSection[] = [],
): RowsByLevel {
    return Object.fromEntries(
        gradeLevels.map((level) => {
            const own = sections.filter((section) => section.grade_level_id === level.id);
            const copies = offer.filter((section) => section.grade_level_id === level.id);

            return [
                level.id,
                [
                    ...toRows(own).map((row, index) => ({
                        ...row,
                        adviserId: own[index].adviser?.id ?? null,
                        seats: seatsText(own[index].seats),
                        savedAdviser: own[index].adviser,
                        offered: false,
                        ticked: true,
                    })),
                    ...copies.map(offeredRow),
                ],
            ];
        }),
    );
}

/**
 * The rows redrawn for the grade levels in use now, once the page's list of
 * levels has changed under the editor, as it does when a save is refused
 * because a level was restored or archived since the page was drawn.
 *
 * A level the rows were drawn with keeps its edits. A level that came back
 * is drawn from what is saved, so its sections are shown and posted again
 * rather than removed for being missing. A level that went away drops out.
 */
export function redrawLevels(
    gradeLevels: GradeLevel[],
    drawnWith: number[],
    rows: RowsByLevel,
    saved: RowsByLevel,
): RowsByLevel {
    return Object.fromEntries(
        gradeLevels.map((level) => [
            level.id,
            drawnWith.includes(level.id) ? (rows[level.id] ?? []) : (saved[level.id] ?? []),
        ]),
    );
}
