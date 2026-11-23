import { CopyFromGradeLevel } from './CopyFromGradeLevel';
import { gradeLevelView } from './gradeLevelView';
import { PricesForGradeLevel } from './PricesForGradeLevel';
import type { AddableRow, FeeGroupProp, GradeLevelProp, PlanProp } from './types';
import type { useScheduleDrafts } from './useScheduleDrafts';

type Drafts = ReturnType<typeof useScheduleDrafts>;

/**
 * One grade level's fees: what its education level sets for every grade
 * level, locked here, and the grade level's own extras, which it can add,
 * price and take off as before.
 */
export function GradeLevelPrices({
    level,
    gradeLevels,
    grades,
    educationLevels,
    addable,
    plans,
    categories,
}: {
    level: GradeLevelProp;
    /** Every grade level on screen, to copy from. */
    gradeLevels: GradeLevelProp[];
    grades: Drafts;
    educationLevels: Drafts;
    addable: AddableRow[];
    plans: PlanProp[];
    categories: FeeGroupProp[];
}) {
    const view = gradeLevelView(level, grades, educationLevels, addable);

    return (
        <PricesForGradeLevel
            level={level}
            rows={view.rows}
            addable={view.addable}
            plans={plans}
            categories={categories}
            priceAt={view.priceAt}
            isUpfront={view.isUpfront}
            setElsewhere={(rowKey) => (view.isShared(rowKey) ? `Set for all ${level.group}` : null)}
            onChange={(rowKey, planId, centavos) => grades.edit(level.id, rowKey, planId, centavos)}
            onMarkUpfront={(rowKeys, paidUpfront) =>
                grades.markUpfront(level.id, rowKeys, paidUpfront)
            }
            onAdd={(items) => grades.add(level.id, items)}
            onRemove={(rowKeys) => grades.remove(level.id, rowKeys)}
            copyAction={
                <CopyFromGradeLevel
                    level={level}
                    sources={gradeLevels
                        .filter((other) => other.id !== level.id && ! other.archived)
                        .map((other) => ({
                            ...other,
                            // One name per fee item, even when it is priced per size.
                            feeNames: [...new Set(grades.rowsFor(other.id).map((row) => row.name))],
                        }))
                        .filter((other) => other.feeNames.length > 0)}
                    rowCount={view.rows.length - view.rows.filter((row) => view.isShared(row.key)).length}
                    // Only this grade level's own extras are replaced; what
                    // its education level sets stays as it is.
                    onCopy={(sourceId) => grades.copyFrom(sourceId, level.id, view.sharedKeys)}
                />
            }
        />
    );
}
