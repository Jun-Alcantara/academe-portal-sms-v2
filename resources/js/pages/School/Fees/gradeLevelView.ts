import { groupAddableByItem, type AddableItem, type AddableRow, type GradeLevelProp } from './types';
import type { useScheduleDrafts } from './useScheduleDrafts';

type Drafts = ReturnType<typeof useScheduleDrafts>;

/** One grade level's list as the screen shows it: what it pays, and who sets each row. */
export interface GradeLevelView {
    rows: AddableRow[];
    priceAt: (rowKey: string, planId: number) => number | null;
    isUpfront: (rowKey: string) => boolean;
    /** Set for the whole education level, so not changeable on this grade level. */
    isShared: (rowKey: string) => boolean;
    /** What the grade level could still be given as its own. */
    addable: AddableItem[];
    /**
     * Every row its education level sets or is about to stop setting. A
     * grade level never drafts a change to these.
     */
    sharedKeys: Set<string>;
}

/**
 * A grade level's list, put together from two places: the rows its
 * education level (such as Elementary) sets for every grade level under
 * it, and the grade level's own extras.
 *
 * The shared rows are read from the education level's drafts, so a
 * change to all of Elementary shows on Grade 3 before it is saved.
 *
 * A row the education level is about to drop is left off too, even
 * though the grade level's saved copy still has it: Save takes it off
 * every grade level, and showing it here as Grade 3's own would say the
 * opposite.
 *
 * An archived grade level is shown exactly as it was saved. It is no
 * longer kept in step with its education level.
 */
export function gradeLevelView(
    level: GradeLevelProp,
    grades: Drafts,
    educationLevels: Drafts,
    addable: AddableRow[],
): GradeLevelView {
    const groupId = level.archived ? null : level.groupId;

    const shared = new Set(groupId === null ? [] : educationLevels.rowsFor(groupId).map((row) => row.key));
    const sharedKeys = new Set(shared);

    if (groupId !== null) {
        for (const row of addable) {
            if (educationLevels.isSaved(groupId, row.key)) {
                sharedKeys.add(row.key);
            }
        }
    }

    const own = new Set(
        grades
            .rowsFor(level.id)
            .filter((row) => ! sharedKeys.has(row.key))
            .map((row) => row.key),
    );

    return {
        rows: addable.filter((row) => shared.has(row.key) || own.has(row.key)),
        priceAt: (rowKey, planId) =>
            shared.has(rowKey) && groupId !== null
                ? educationLevels.priceAt(groupId, rowKey, planId)
                : grades.priceAt(level.id, rowKey, planId),
        isUpfront: (rowKey) =>
            shared.has(rowKey) && groupId !== null
                ? educationLevels.isUpfront(groupId, rowKey)
                : grades.isUpfront(level.id, rowKey),
        isShared: (rowKey) => shared.has(rowKey),
        addable: groupAddableByItem(
            grades
                .addableFor(level.id)
                .flatMap((item) => item.rows)
                .filter((row) => ! sharedKeys.has(row.key)),
        ),
        sharedKeys,
    };
}
