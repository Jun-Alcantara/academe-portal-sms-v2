import { Head } from '@inertiajs/react';
import { useState } from 'react';
import { Alert, MasterDetail, MasterDetailEmpty } from '@/components/ui';
import { SchoolShell } from '../SchoolShell';
import { AddGradeSpecificFee } from './AddGradeSpecificFee';
import { CopyPreviousYear } from './CopyPreviousYear';
import { EducationLevelPrices } from './EducationLevelPrices';
import { FeesActions } from './FeesActions';
import { FeesSaveBar } from './FeesSaveBar';
import { gradeLevelView } from './gradeLevelView';
import { GradeLevelPriceList } from './GradeLevelPriceList';
import { GradeLevelPrices } from './GradeLevelPrices';
import { SchoolYearPicker, type SchoolYearOption } from './SchoolYearPicker';
import {
    describeScheduleChanges,
    type AddableRow,
    type EducationLevelProp,
    type FeeGroupProp,
    type GradeLevelProp,
    type PlanProp,
    type Schedules,
    type Upfront,
} from './types';
import { useScheduleDrafts } from './useScheduleDrafts';
import { useScheduleSave } from './useScheduleSave';
import { useUnsavedChangesGuard } from './useUnsavedChangesGuard';

interface Props {
    gradeLevels: GradeLevelProp[];
    /** Groups such as Elementary, each with fees all its grade levels pay. */
    educationLevels: EducationLevelProp[];
    /** Everything a grade level could be made to pay for. */
    addable: AddableRow[];
    plans: PlanProp[];
    categories: FeeGroupProp[];
    /** What each grade level already pays for, and what it costs. */
    schedules: Schedules;
    /** Which rows each grade level takes in full at enrollment. */
    upfront: Upfront;
    /** The same two, for each education level's own list. */
    levelSchedules: Schedules;
    levelUpfront: Upfront;
    /** The year on screen, or null at a school with no school year yet. */
    schoolYear: SchoolYearOption | null;
    schoolYears: SchoolYearOption[];
    /** The year Copy would take from, or null when there is nothing to copy. */
    copyFrom: { name: string } | null;
    saveUrl: string;
    copyUrl: string;
    itemsUrl: string;
    logoutUrl: string;
}

/**
 * What each grade level pays for, and how much, in one school year: the
 * schedule of fees, which is what Philippine schools already call this.
 * There are no dates in it despite the name.
 *
 * The school builds each grade level's list: it adds the things that
 * level actually pays for, so Nursery simply has no PE Uniform row.
 * Then a price for each way of paying, every one of them typed. Cash
 * costing less than monthly is a thing schools do, so nothing here works
 * one price out from another.
 *
 * Grade levels on the left rather than all of them down the page. A
 * dozen levels times a dozen rows times four plans is hundreds of boxes,
 * and a page of that is not something anyone can work in. Every level is
 * still loaded at once, so moving between Grade 1 and Grade 10 to
 * compare them costs nothing, and one Save writes the lot.
 *
 * A group such as Elementary can be priced as a whole, from its heading
 * in the list: every grade level under it pays those fees, locked on the
 * grade level. A grade level adds its own extras on top.
 */
export default function Schedule({
    gradeLevels,
    educationLevels,
    addable,
    plans,
    categories,
    schedules,
    upfront,
    levelSchedules,
    levelUpfront,
    schoolYear,
    schoolYears,
    copyFrom,
    saveUrl,
    copyUrl,
    itemsUrl,
    logoutUrl,
}: Props) {
    const [selectedId, setSelectedId] = useState<number | null>(null);
    const [selectedGroupId, setSelectedGroupId] = useState<number | null>(
        educationLevels[0]?.id ?? null,
    );
    /** Grade levels picked to be given fees of their own, this visit. */
    const [picked, setPicked] = useState<Set<number>>(new Set());

    const grades = useScheduleDrafts({ schedules, upfront, addable, plans, ownerField: 'grade_level_id' });
    const groups = useScheduleDrafts({
        schedules: levelSchedules,
        upfront: levelUpfront,
        addable,
        plans,
        ownerField: 'level_category_id',
    });
    const saving = useScheduleSave({
        grades,
        educationLevels: groups,
        schoolYearId: schoolYear?.id ?? null,
        saveUrl,
    });

    useUnsavedChangesGuard(saving.unsaved, 'change');

    const selected = gradeLevels.find((level) => level.id === selectedId) ?? null;
    const selectedGroup = educationLevels.find((group) => group.id === selectedGroupId) ?? null;
    const viewOf = (level: GradeLevelProp) => gradeLevelView(level, grades, groups, addable);

    /** Whether a grade level has fees of its own, on top of its education level's. */
    const hasOwnFees = (id: number) => {
        const level = gradeLevels.find((each) => each.id === id);
        const view = level ? viewOf(level) : null;

        return view !== null && view.rows.some((row) => ! view.isShared(row.key));
    };

    const openGradeLevel = (id: number) => {
        setPicked(new Set([...picked, id]));
        setSelectedId(id);
        setSelectedGroupId(null);
    };

    return (
        <SchoolShell logoutUrl={logoutUrl}>
            <Head title="Schedule of fees" />

            <div>
                <h1 className="text-foreground text-xl font-semibold">Schedule of fees</h1>
                <p className="text-muted-foreground mt-1 max-w-2xl text-sm">
                    What each grade level pays for this school year, and how much. Add only what
                    that level is actually charged (Nursery need not pay for a PE uniform), then
                    type a price for each way of paying.
                </p>
            </div>

            <FeesActions
                left={schoolYear && <SchoolYearPicker current={schoolYear} years={schoolYears} />}
            />

            {schoolYear === null ? (
                <Alert tone="info" title="No school year yet">
                    Prices belong to a school year. Once one is set up, this is where you say what
                    each grade level costs in it.
                </Alert>
            ) : (
                <>
                    {copyFrom && (
                        <div className="mb-3">
                            <CopyPreviousYear
                                previousYearName={copyFrom.name}
                                schoolYearId={schoolYear.id}
                                copyUrl={copyUrl}
                                title={`Copy the prices from ${copyFrom.name}?`}
                            >
                                Every grade level&rsquo;s list and every price lands exactly as it
                                was last year. Nothing is raised for you. It replaces whatever is
                                here now, and each one is still worth checking.
                            </CopyPreviousYear>
                        </div>
                    )}

                    <MasterDetail
                        list={
                            <GradeLevelPriceList
                                levels={gradeLevels}
                                isShown={(id) => picked.has(id) || id === selectedId || hasOwnFees(id)}
                                paysForCount={(id) => {
                                    const level = gradeLevels.find((each) => each.id === id);

                                    return level ? viewOf(level).rows.length : 0;
                                }}
                                isPriced={(id) => {
                                    const level = gradeLevels.find((each) => each.id === id);
                                    const view = level ? viewOf(level) : null;

                                    return view !== null && view.rows.some((row) =>
                                        plans.some((plan) => view.priceAt(row.key, plan.id) !== null),
                                    );
                                }}
                                selectedId={selectedId}
                                isDirty={grades.isDirty}
                                onSelect={openGradeLevel}
                                wholeGroup={{
                                    has: (id) => educationLevels.some((group) => group.id === id),
                                    selectedId: selectedGroupId,
                                    paysForCount: (id) => groups.rowsFor(id).length,
                                    isDirty: groups.isDirty,
                                    onSelect: setSelectedGroupId,
                                }}
                                footer={
                                    <AddGradeSpecificFee
                                        levels={gradeLevels.filter((level) => ! level.archived)}
                                        hasOwnFees={hasOwnFees}
                                        onPick={openGradeLevel}
                                    />
                                }
                            />
                        }
                        detail={
                            selectedGroup !== null ? (
                                <EducationLevelPrices
                                    educationLevel={selectedGroup}
                                    drafts={groups}
                                    plans={plans}
                                    categories={categories}
                                />
                            ) : selected === null ? (
                                <MasterDetailEmpty>
                                    Pick an education level to price. If there are none, add
                                    grade levels in school setup first.
                                </MasterDetailEmpty>
                            ) : (
                                <GradeLevelPrices
                                    level={selected}
                                    gradeLevels={gradeLevels}
                                    grades={grades}
                                    educationLevels={groups}
                                    addable={addable}
                                    plans={plans}
                                    categories={categories}
                                />
                            )
                        }
                    />

                    {addable.length === 0 && (
                        <p className="text-muted-foreground mt-3 text-xs">
                            The rows of these tables are your fee items.{' '}
                            <a className="text-primary underline" href={itemsUrl}>
                                Write down what you charge for
                            </a>{' '}
                            and they will appear here.
                        </p>
                    )}
                </>
            )}

            <FeesSaveBar
                added={saving.unsaved}
                updated={0}
                label={describeScheduleChanges(
                    grades.addedCount + groups.addedCount,
                    grades.removedCount + groups.removedCount,
                    grades.pricedCount + groups.pricedCount,
                    grades.markedCount + groups.markedCount,
                )}
                processing={saving.processing}
                onSave={saving.save}
                onDiscard={saving.discardAll}
            />
        </SchoolShell>
    );
}
