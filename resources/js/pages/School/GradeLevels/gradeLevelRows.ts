import { newRow, toPayload, toRows, type Row } from '../rows';
import type { CategoryRow } from '../Setup/GradeLevelGroupDetail';
import type { ArchiveProps, GroupProp } from './types';

/** How a saved row can be archived. Null for a row added here. */
export interface ArchiveInfo {
    url: string;
    refusal: string | null;
    attached: string[];
}

/** One grade level being edited. */
export interface LevelRow extends Row {
    /**
     * The group it stood in when the page opened, or null for a level added
     * here. Moving it to another group is what can make its terms change.
     */
    homeGroupKey: string | null;
    archive: ArchiveInfo | null;
}

/** One group being edited, with the terms it was last saved against. */
export interface GroupRow extends CategoryRow {
    gradeLevels: LevelRow[];
    /** The set the running year started this group on, if there is one. */
    runningTermSetId: number | null;
    archive: ArchiveInfo | null;
    upcomingKeepsTerms: boolean;
}

/** Archive confirms are named by the saved id, which never changes. */
export const levelArchiveId = (id: number) => `archive-level-${id}`;
export const groupArchiveId = (id: number) => `archive-group-${id}`;

function archiveInfo(row: ArchiveProps): ArchiveInfo {
    return { url: row.archive_url, refusal: row.archive_refusal, attached: row.attached };
}

/** Groups as they came from the server, ready to edit. */
export function toGroupRows(groups: GroupProp[]): GroupRow[] {
    return groups.map((group) => {
        const [row] = toRows([group]);

        return {
            ...row,
            termSetId: group.term_set_id === null ? '' : String(group.term_set_id),
            runningTermSetId: group.running_term_set_id,
            archive: archiveInfo(group),
            upcomingKeepsTerms: group.upcoming_keeps_terms,
            gradeLevels: toRows(group.grade_levels).map((level, index) => ({
                ...level,
                homeGroupKey: row.key,
                archive: archiveInfo(group.grade_levels[index]),
            })),
        };
    });
}

/** A group the admin has just added, with one empty level to start on. */
export function newGroupRow(): GroupRow {
    return {
        ...newRow(),
        termSetId: '',
        runningTermSetId: null,
        archive: null,
        upcomingKeepsTerms: false,
        gradeLevels: [newLevelRow()],
    };
}

/** A level added to a group that is already open. */
export function newLevelRow(): LevelRow {
    return { ...newRow(), homeGroupKey: null, archive: null };
}

/**
 * Every level's place in the whole order, 1 to n across all groups.
 *
 * Worked out from the rows as they stand, so it follows a drag or a move
 * before anything is saved.
 */
export function numberLevels(groups: GroupRow[]): Record<string, number> {
    const numbers: Record<string, number> = {};
    let next = 1;

    groups.forEach((group) =>
        group.gradeLevels.forEach((level) => {
            numbers[level.key] = next;
            next += 1;
        }),
    );

    return numbers;
}

/** Put a level at the bottom of another group, taking it out of this one. */
export function moveLevel(groups: GroupRow[], levelKey: string, targetKey: string): GroupRow[] {
    const level = groups.flatMap((group) => group.gradeLevels).find((item) => item.key === levelKey);

    if (!level) {
        return groups;
    }

    return groups.map((group) => {
        const without = group.gradeLevels.filter((item) => item.key !== levelKey);

        return group.key === targetKey
            ? { ...group, gradeLevels: [...without, level] }
            : { ...group, gradeLevels: without };
    });
}

/**
 * Whether a group can be dropped from the page. Only one added here, with
 * nothing saved inside it: this screen never removes a saved group or level.
 */
export function canRemoveGroup(group: GroupRow): boolean {
    return group.id === null && group.gradeLevels.every((level) => level.id === null);
}

/** What the server takes back, in the order shown. */
export function toGroupPayload(groups: GroupRow[]) {
    return groups.map((group) => ({
        ...toPayload([group])[0],
        term_set_id: group.termSetId === '' ? null : Number(group.termSetId),
        grade_levels: toPayload(group.gradeLevels),
    }));
}

/** The errors that belong to one group, with the `categories.N.` stripped off. */
export function errorsForGroup(
    errors: Record<string, string>,
    index: number,
): Record<string, string> {
    const prefix = `categories.${index}.`;

    return Object.fromEntries(
        Object.entries(errors)
            .filter(([key]) => key.startsWith(prefix))
            .map(([key, message]) => [key.slice(prefix.length), message]),
    );
}

/**
 * The group a level came from, when it now sits under a group that follows
 * different terms. Null when nothing changes for it.
 */
export function groupWithOtherTerms(
    level: LevelRow,
    group: GroupRow,
    groups: GroupRow[],
): GroupRow | null {
    if (level.homeGroupKey === null || level.homeGroupKey === group.key) {
        return null;
    }

    const home = groups.find((other) => other.key === level.homeGroupKey);

    return home && home.termSetId !== group.termSetId ? home : null;
}
