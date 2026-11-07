import { Head } from '@inertiajs/react';
import { Alert, Button, MasterDetail, MasterDetailEmpty } from '@/components/ui';
import { FeesActions } from '../Fees/FeesActions';
import { FeesSaveBar } from '../Fees/FeesSaveBar';
import { GradeOrderNote } from '../GradeOrderNote';
import { PlusIcon } from '../icons';
import { SchoolShell } from '../SchoolShell';
import { GradeLevelGroupList } from '../Setup/GradeLevelGroupList';
import { ArchivedGradeLevels } from './ArchivedGradeLevels';
import { newGroupRow } from './levelRows';
import { OpenGroup } from './OpenGroup';
import type { ArchivedGroupProp, ArchivedLevelProp, GroupProp, TermSetOption } from './types';
import { useGradeLevelEditor } from './useGradeLevelEditor';

interface Props {
    categories: GroupProp[];
    archivedGroups: ArchivedGroupProp[];
    archivedLevels: ArchivedLevelProp[];
    termSets: TermSetOption[];
    /** The last grade level in use, where students graduate. */
    graduatingGrade: string | null;
    runningYearName: string | null;
    upcomingYearName: string | null;
    submitUrl: string;
    logoutUrl: string;
}

/**
 * A school's grade level groups and grade levels, after setup.
 *
 * Laid out like the fee items screen: the groups down the left, the open
 * one beside it, Add above the card on the left and Save and Discard above
 * it on the right. A group can be added, renamed, reordered and put on
 * other terms, and its levels can be added, renamed and reordered. A level
 * changes group only through Move to. Nothing here deletes anything that was saved: a
 * saved row is archived instead, and what is archived is listed below,
 * apart, with a way back.
 */
export default function GradeLevels({
    categories,
    archivedGroups,
    archivedLevels,
    termSets,
    graduatingGrade,
    runningYearName,
    upcomingYearName,
    submitUrl,
    logoutUrl,
}: Props) {
    const editor = useGradeLevelEditor(categories, submitUrl);
    const { rows, setRows, selection, errors, processing, dirty } = editor;
    const selected = selection.selected;

    return (
        <SchoolShell logoutUrl={logoutUrl}>
            <Head title="Grade levels" />

            <div>
                <h1 className="text-foreground text-xl font-semibold">Grade levels</h1>
                <p className="text-muted-foreground mt-1 max-w-2xl text-sm">
                    {runningYearName
                        ? `The grade levels your school teaches, in ${runningYearName} and after.`
                        : 'The grade levels your school teaches.'}
                </p>
            </div>

            <div className="mt-6 space-y-4">
                <GradeOrderNote graduatingGrade={graduatingGrade} />

                {errors.archive && <Alert tone="error" title={errors.archive} />}
                {errors.categories && <Alert tone="error" title={errors.categories} />}
            </div>

            <FeesActions
                left={
                    <Button
                        type="button"
                        variant="ghost-primary"
                        onClick={() => selection.add(newGroupRow())}
                    >
                        <PlusIcon />
                        Add a group
                    </Button>
                }
            >
                <FeesSaveBar
                    // Only whether anything changed matters here. The list is
                    // short and never searched, so nothing a Save writes is
                    // out of sight, and a count would add nothing.
                    added={0}
                    updated={dirty ? 1 : 0}
                    label="Save changes"
                    processing={processing}
                    onSave={editor.submit}
                    onDiscard={editor.discard}
                />
            </FeesActions>

            <MasterDetail
                list={
                    <GradeLevelGroupList
                        rows={rows}
                        selectedKey={selection.selectedKey}
                        errors={errors}
                        onReorder={setRows}
                        onSelect={selection.select}
                    />
                }
                detail={
                    selected === null ? (
                        <MasterDetailEmpty>
                            Add a group to begin. The grade levels go inside it.
                        </MasterDetailEmpty>
                    ) : (
                        <OpenGroup
                            /* Keyed, so the name field focuses itself on a group
                               that was just added, and only on that one. */
                            key={selected.key}
                            editor={editor}
                            group={selected}
                            termSets={termSets}
                            years={{
                                running: runningYearName,
                                upcoming: upcomingYearName,
                            }}
                        />
                    )
                }
            />

            {dirty && (
                <p className="text-muted-foreground mt-3 text-xs">
                    Archive and Restore are switched off until you save or discard your changes.
                </p>
            )}

            <ArchivedGradeLevels
                groups={archivedGroups}
                levels={archivedLevels}
                locked={dirty || processing}
                onRestore={editor.act}
            />
        </SchoolShell>
    );
}
