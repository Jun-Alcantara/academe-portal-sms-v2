import { router } from '@inertiajs/react';
import { useState } from 'react';
import { MasterDetail, MasterDetailEmpty, openOverlay } from '@/components/ui';
import { AddGroupPicker } from './AddGroupPicker';
import { GradeOrderPicture } from './GradeOrderPicture';
import { GradeLevelGroupDetail, type CategoryRow } from './GradeLevelGroupDetail';
import { GradeLevelGroupList } from './GradeLevelGroupList';
import { RemovedLevelsConfirm, type RemovedLevel } from './RemovedLevelsConfirm';
import { withoutFixed } from '../fixedErrors';
import { newRow, replaceRow, toPayload, toRows, type Row } from '../rows';
import { SetupShell, type WizardProps } from './SetupShell';
import { StepActions } from './StepActions';
import { useRowSelection } from '../useRowSelection';

interface Props extends WizardProps {
    categories: {
        id: number;
        name: string;
        term_set_id: number | null;
        grade_levels: { id: number; name: string; sections_count: number }[];
    }[];
    termSets: { id: number; name: string }[];
}

/**
 * Step four. The order set here is the only thing in the system that knows
 * how grades follow one another (across groups as well as inside them), so
 * the list being in the right order is the point of the screen.
 *
 * Groups down the left, the one being worked on beside it. Each row of the
 * list names the range it covers, so the whole sequence stays readable while
 * only one group is open.
 */
export default function GradeLevels({ categories, termSets, ...wizard }: Props) {
    const [rows, setRows] = useState<CategoryRow[]>(() =>
        categories.map((category) => ({
            ...toRows([category])[0],
            termSetId: category.term_set_id === null ? '' : String(category.term_set_id),
            gradeLevels: toRows(category.grade_levels),
        })),
    );
    const selection = useRowSelection(rows, setRows);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);

    const submit = () => {
        setProcessing(true);
        router.post(
            window.location.pathname,
            {
                categories: rows.map((row) => ({
                    ...toPayload([row])[0],
                    term_set_id: row.termSetId === '' ? null : Number(row.termSetId),
                    grade_levels: toPayload(row.gradeLevels),
                })),
            },
            { onError: setErrors, onFinish: () => setProcessing(false) },
        );
    };

    const selected = selection.selected;
    const removedWithSections = removedLevels(categories, rows);

    return (
        <SetupShell {...wizard}>
            <form
                onSubmit={(event) => {
                    event.preventDefault();

                    if (removedWithSections.length > 0) {
                        openOverlay(CONFIRM_ID);
                    } else {
                        submit();
                    }
                }}
            >
                <GradeOrderPicture rows={rows} />

                <div className="mt-4">
                    <MasterDetail
                        list={
                            <GradeLevelGroupList
                                rows={rows}
                                selectedKey={selection.selectedKey}
                                errors={errors}
                                onReorder={setRows}
                                onSelect={selection.select}
                                onAdd={() => openOverlay(ADD_GROUP_ID)}
                            />
                        }
                        detail={
                            selected === null ? (
                                <MasterDetailEmpty>
                                    Add a group to begin: Elementary, Junior High School, and so on. The grade levels go
                                    inside it.
                                </MasterDetailEmpty>
                            ) : (
                                <GradeLevelGroupDetail
                                    /* Keyed, so switching groups remounts the
                                       panel, which is what lets the name
                                       field focus itself on a group that was
                                       just added, and only on that one. */
                                    key={selected.key}
                                    row={selected}
                                    index={rows.indexOf(selected)}
                                    termSets={termSets}
                                    errors={errors}
                                    autoFocusName={selected.key === selection.focusKey}
                                    onChange={(next) => {
                                        setRows(replaceRow(rows, next));
                                        setErrors(
                                            withoutFixed(errors, `categories.${rows.indexOf(selected)}`, {
                                                name: next.name.trim() !== '',
                                                term_set_id: next.termSetId !== '',
                                                grade_levels: next.gradeLevels.length > 0,
                                                ...Object.fromEntries(
                                                    next.gradeLevels.map((level, at) => [
                                                        `grade_levels.${at}.name`,
                                                        level.name.trim() !== '',
                                                    ]),
                                                ),
                                            }),
                                        );
                                    }}
                                    onRemove={() => selection.remove(selected.key)}
                                />
                            )
                        }
                    />
                </div>

                <StepActions
                    processing={processing}
                    error={
                        errors.categories ??
                        (Object.keys(errors).some((key) => key.startsWith('categories.'))
                            ? 'Some groups need attention. Open the ones marked on the left to see what to fix.'
                            : undefined)
                    }
                />
            </form>

            <RemovedLevelsConfirm id={CONFIRM_ID} levels={removedWithSections} onConfirm={submit} />
            <AddGroupPicker
                id={ADD_GROUP_ID}
                taken={rows.map((row) => row.name)}
                onPick={(preset) =>
                    selection.add({
                        ...newRow(preset?.name ?? ''),
                        termSetId: '',
                        gradeLevels: preset ? preset.levels.map((level) => newRow(level)) : [newRow()],
                    })
                }
            />
        </SetupShell>
    );
}

const CONFIRM_ID = 'removed-grade-levels-confirm';
const ADD_GROUP_ID = 'add-grade-level-group';

/** Saved grade levels with sections that are no longer in any group. */
function removedLevels(categories: Props['categories'], rows: CategoryRow[]): RemovedLevel[] {
    const kept = new Set(rows.flatMap((row) => row.gradeLevels.map((level: Row) => level.id)));

    return categories
        .flatMap((category) => category.grade_levels)
        .filter((level) => level.sections_count > 0 && !kept.has(level.id))
        .map((level) => ({ name: level.name, sections: level.sections_count }));
}
