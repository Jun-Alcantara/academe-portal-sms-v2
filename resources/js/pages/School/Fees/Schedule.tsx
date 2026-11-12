import { Head } from '@inertiajs/react';
import { useState } from 'react';
import { Alert, MasterDetail, MasterDetailEmpty } from '@/components/ui';
import { SchoolShell } from '../SchoolShell';
import { ApplyToGroup } from './ApplyToGroup';
import { CopyFromGradeLevel } from './CopyFromGradeLevel';
import { CopyPreviousYear } from './CopyPreviousYear';
import { FeesActions } from './FeesActions';
import { FeesSaveBar } from './FeesSaveBar';
import { GradeLevelPriceList } from './GradeLevelPriceList';
import { PricesForGradeLevel } from './PricesForGradeLevel';
import { SchoolYearPicker, type SchoolYearOption } from './SchoolYearPicker';
import {
    describeScheduleChanges,
    type AddableRow,
    type FeeGroupProp,
    type GradeLevelProp,
    type PlanProp,
    type Schedules,
    type Upfront,
} from './types';
import { useScheduleDrafts } from './useScheduleDrafts';
import { useUnsavedChangesGuard } from './useUnsavedChangesGuard';

interface Props {
    gradeLevels: GradeLevelProp[];
    /** Everything a grade level could be made to pay for. */
    addable: AddableRow[];
    plans: PlanProp[];
    categories: FeeGroupProp[];
    /** What each grade level already pays for, and what it costs. */
    schedules: Schedules;
    /** Which rows each grade level takes in full at enrollment. */
    upfront: Upfront;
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
 */
export default function Schedule({
    gradeLevels,
    addable,
    plans,
    categories,
    schedules,
    upfront,
    schoolYear,
    schoolYears,
    copyFrom,
    saveUrl,
    copyUrl,
    itemsUrl,
    logoutUrl,
}: Props) {
    const [selectedId, setSelectedId] = useState<number | null>(gradeLevels[0]?.id ?? null);

    const editor = useScheduleDrafts({
        schedules,
        upfront,
        addable,
        plans,
        schoolYearId: schoolYear?.id ?? null,
        saveUrl,
    });

    useUnsavedChangesGuard(editor.unsaved, 'change');

    const selected = gradeLevels.find((level) => level.id === selectedId) ?? null;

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
            >
                <FeesSaveBar
                    added={editor.unsaved}
                    updated={0}
                    label={describeScheduleChanges(
                        editor.addedCount,
                        editor.removedCount,
                        editor.pricedCount,
                        editor.markedCount,
                    )}
                    processing={editor.processing}
                    onSave={editor.save}
                    onDiscard={editor.discardAll}
                />
            </FeesActions>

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
                                paysForCount={(id) => editor.rowsFor(id).length}
                                isPriced={editor.isPriced}
                                selectedId={selectedId}
                                isDirty={editor.isDirty}
                                onSelect={setSelectedId}
                            />
                        }
                        detail={
                            selected === null ? (
                                <MasterDetailEmpty>
                                    Pick a grade level to price. If there are none, add them in
                                    school setup first.
                                </MasterDetailEmpty>
                            ) : (
                                <PricesForGradeLevel
                                    level={selected}
                                    rows={editor.rowsFor(selected.id)}
                                    addable={editor.addableFor(selected.id)}
                                    plans={plans}
                                    categories={categories}
                                    priceAt={(rowKey, planId) =>
                                        editor.priceAt(selected.id, rowKey, planId)
                                    }
                                    isUpfront={(rowKey) => editor.isUpfront(selected.id, rowKey)}
                                    onChange={(rowKey, planId, centavos) =>
                                        editor.edit(selected.id, rowKey, planId, centavos)
                                    }
                                    onMarkUpfront={(rowKeys, paidUpfront) =>
                                        editor.markUpfront(selected.id, rowKeys, paidUpfront)
                                    }
                                    onAdd={(items) => editor.add(selected.id, items)}
                                    onRemove={(rowKey) => editor.remove(selected.id, rowKey)}
                                    applyAction={
                                        selected.group !== null && (
                                            <ApplyToGroup
                                                level={selected}
                                                groupName={selected.group}
                                                targets={gradeLevels
                                                    .filter(
                                                        (level) =>
                                                            level.id !== selected.id &&
                                                            ! level.archived &&
                                                            level.group === selected.group,
                                                    )
                                                    .map((level) => ({
                                                        ...level,
                                                        hasFees: editor.rowsFor(level.id).length > 0,
                                                    }))}
                                                onApply={(targetIds) =>
                                                    editor.copyFrom(selected.id, targetIds)
                                                }
                                            />
                                        )
                                    }
                                    copyAction={
                                        <CopyFromGradeLevel
                                            level={selected}
                                            sources={gradeLevels
                                                .filter(
                                                    (level) =>
                                                        level.id !== selected.id && ! level.archived,
                                                )
                                                .map((level) => ({
                                                    ...level,
                                                    // One name per fee item, even when it is priced per size.
                                                    feeNames: [
                                                        ...new Set(
                                                            editor
                                                                .rowsFor(level.id)
                                                                .map((row) => row.name),
                                                        ),
                                                    ],
                                                }))
                                                .filter((level) => level.feeNames.length > 0)}
                                            rowCount={editor.rowsFor(selected.id).length}
                                            onCopy={(sourceId) =>
                                                editor.copyFrom(sourceId, selected.id)
                                            }
                                        />
                                    }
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
        </SchoolShell>
    );
}
