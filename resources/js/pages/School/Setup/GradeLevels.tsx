import { router } from '@inertiajs/react';
import { useState } from 'react';
import { Alert, MasterDetail, MasterDetailEmpty } from '@/components/ui';
import { GradeLevelGroupDetail, type CategoryRow } from './GradeLevelGroupDetail';
import { GradeLevelGroupList } from './GradeLevelGroupList';
import { newRow, replaceRow, toPayload, toRows } from '../rows';
import { SetupShell, type WizardProps } from './SetupShell';
import { StepActions } from './StepActions';
import { useRowSelection } from '../useRowSelection';

interface Props extends WizardProps {
    categories: {
        id: number;
        name: string;
        term_set_id: number | null;
        grade_levels: { id: number; name: string }[];
    }[];
    termSets: { id: number; name: string }[];
}

/**
 * Step four. The order set here is the only thing in the system that knows
 * how grades follow one another — across groups as well as inside them — so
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

    return (
        <SetupShell {...wizard}>
            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    submit();
                }}
            >
                <Alert tone="info" title="Lowest at the top">
                    The order of the groups, and of the levels inside them, is how the system
                    works out a student&rsquo;s next grade level — across groups as well as
                    within one. The very last level is where they graduate.
                </Alert>

                <div className="mt-4">
                    <MasterDetail
                        list={
                            <GradeLevelGroupList
                                rows={rows}
                                selectedKey={selection.selectedKey}
                                errors={errors}
                                onReorder={setRows}
                                onSelect={selection.select}
                                onAdd={() =>
                                    selection.add({
                                        ...newRow(),
                                        termSetId: '',
                                        gradeLevels: [newRow()],
                                    })
                                }
                            />
                        }
                        detail={
                            selected === null ? (
                                <MasterDetailEmpty>
                                    Add a group to begin — Elementary, Junior High School, and so
                                    on. The grade levels go inside it.
                                </MasterDetailEmpty>
                            ) : (
                                <GradeLevelGroupDetail
                                    /* Keyed, so switching groups remounts the
                                       panel — which is what lets the name
                                       field focus itself on a group that was
                                       just added, and only on that one. */
                                    key={selected.key}
                                    row={selected}
                                    index={rows.indexOf(selected)}
                                    termSets={termSets}
                                    errors={errors}
                                    autoFocusName={selected.key === selection.focusKey}
                                    onChange={(next) => setRows(replaceRow(rows, next))}
                                    onRemove={() => selection.remove(selected.key)}
                                />
                            )
                        }
                    />
                </div>

                <StepActions processing={processing} error={errors.categories} />
            </form>
        </SetupShell>
    );
}
