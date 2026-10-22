import { Head } from '@inertiajs/react';
import { MasterDetail, MasterDetailEmpty } from '@/components/ui';
import { GradeOrderNote } from '../GradeOrderNote';
import { replaceRow } from '../rows';
import { SchoolShell } from '../SchoolShell';
import { GradeLevelGroupList } from '../Setup/GradeLevelGroupList';
import { StepActions } from '../Setup/StepActions';
import { GradeLevelRows } from './GradeLevelRows';
import {
    canRemoveGroup,
    errorsForGroup,
    moveLevel,
    newGroupRow,
    numberLevels,
} from './gradeLevelRows';
import { GroupDetail } from './GroupDetail';
import { TermSetChangeNote } from './TermSetChangeNote';
import type { GroupProp, TermSetOption } from './types';
import { useGradeLevelEditor } from './useGradeLevelEditor';

interface Props {
    categories: GroupProp[];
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
 * Laid out like the setup step: the groups down the left, the open one
 * beside it. A group can be added, renamed, reordered and put on other terms,
 * and its levels can be added, renamed and reordered. A level changes group
 * only through Move to. Nothing here removes anything that was saved.
 */
export default function GradeLevels({
    categories,
    termSets,
    graduatingGrade,
    runningYearName,
    upcomingYearName,
    submitUrl,
    logoutUrl,
}: Props) {
    const { rows, setRows, selection, errors, processing, submit } = useGradeLevelEditor(
        categories,
        submitUrl,
    );

    const selected = selection.selected;
    const groupErrors = errorsForGroup(errors, selected ? rows.indexOf(selected) : -1);

    return (
        <SchoolShell logoutUrl={logoutUrl}>
            <Head title="Grade levels" />

            <div className="mx-auto max-w-5xl">
                <h1 className="text-foreground text-xl font-semibold">Grade levels</h1>
                <p className="text-muted-foreground mt-1 text-sm">
                    {runningYearName
                        ? `The grade levels your school teaches, in ${runningYearName} and after.`
                        : 'The grade levels your school teaches.'}
                </p>

                <form
                    className="mt-6"
                    onSubmit={(event) => {
                        event.preventDefault();
                        submit();
                    }}
                >
                    <GradeOrderNote graduatingGrade={graduatingGrade} />

                    <div className="mt-4">
                        <MasterDetail
                            list={
                                <GradeLevelGroupList
                                    rows={rows}
                                    selectedKey={selection.selectedKey}
                                    errors={errors}
                                    onReorder={setRows}
                                    onSelect={selection.select}
                                    onAdd={() => selection.add(newGroupRow())}
                                />
                            }
                            detail={
                                selected === null ? (
                                    <MasterDetailEmpty>
                                        Add a group to begin. The grade levels go inside it.
                                    </MasterDetailEmpty>
                                ) : (
                                    <GroupDetail
                                        /* Keyed, so the name field focuses itself on
                                           a group that was just added, and only on
                                           that one. */
                                        key={selected.key}
                                        row={selected}
                                        termSets={termSets}
                                        errors={groupErrors}
                                        autoFocusName={selected.key === selection.focusKey}
                                        onChange={(next) => setRows(replaceRow(rows, next))}
                                        onRemove={
                                            canRemoveGroup(selected)
                                                ? () => selection.remove(selected.key)
                                                : undefined
                                        }
                                    >
                                        <TermSetChangeNote
                                            group={selected}
                                            termSets={termSets}
                                            runningYearName={runningYearName}
                                            upcomingYearName={upcomingYearName}
                                        />

                                        <GradeLevelRows
                                            group={selected}
                                            groups={rows}
                                            termSets={termSets}
                                            numbers={numberLevels(rows)}
                                            errors={groupErrors}
                                            onChange={(gradeLevels) =>
                                                setRows(
                                                    replaceRow(rows, { ...selected, gradeLevels }),
                                                )
                                            }
                                            onMove={(levelKey, targetKey) =>
                                                setRows(moveLevel(rows, levelKey, targetKey))
                                            }
                                        />
                                    </GroupDetail>
                                )
                            }
                        />
                    </div>

                    <StepActions
                        processing={processing}
                        error={errors.categories}
                        label="Save grade levels"
                    />
                </form>
            </div>
        </SchoolShell>
    );
}
