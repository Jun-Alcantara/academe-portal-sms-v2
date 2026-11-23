import { PricesForGradeLevel } from './PricesForGradeLevel';
import type { EducationLevelProp, FeeGroupProp, PlanProp } from './types';
import type { useScheduleDrafts } from './useScheduleDrafts';

/**
 * The fees every grade level in one education level pays, such as all of
 * Elementary: the same table as a grade level's, saved by the same Save.
 *
 * Whatever is set here shows on each grade level under it, locked there.
 * A grade level's own extras are added on the grade level.
 */
export function EducationLevelPrices({
    educationLevel,
    drafts,
    plans,
    categories,
}: {
    educationLevel: EducationLevelProp;
    drafts: ReturnType<typeof useScheduleDrafts>;
    plans: PlanProp[];
    categories: FeeGroupProp[];
}) {
    const id = educationLevel.id;

    return (
        <PricesForGradeLevel
            level={{
                id,
                name: `All ${educationLevel.name}`,
                group: educationLevel.name,
                groupId: id,
                archived: false,
            }}
            intro={`Every grade level in ${educationLevel.name} pays these. To charge one grade level something extra, add it on that grade level.`}
            rows={drafts.rowsFor(id)}
            addable={drafts.addableFor(id)}
            plans={plans}
            categories={categories}
            priceAt={(rowKey, planId) => drafts.priceAt(id, rowKey, planId)}
            isUpfront={(rowKey) => drafts.isUpfront(id, rowKey)}
            onChange={(rowKey, planId, centavos) => drafts.edit(id, rowKey, planId, centavos)}
            onMarkUpfront={(rowKeys, paidUpfront) => drafts.markUpfront(id, rowKeys, paidUpfront)}
            onAdd={(items) => drafts.add(id, items)}
            onRemove={(rowKey) => drafts.remove(id, rowKey)}
        />
    );
}
