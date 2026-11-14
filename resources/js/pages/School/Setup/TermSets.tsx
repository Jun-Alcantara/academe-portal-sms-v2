import { router } from '@inertiajs/react';
import { useState } from 'react';
import { MasterDetail, MasterDetailEmpty } from '@/components/ui';
import { withoutFixed } from '../fixedErrors';
import { newRow, replaceRow, toPayload, toRows } from '../rows';
import { SetupShell, type WizardProps } from './SetupShell';
import { StepActions } from './StepActions';
import { TermSetDetail, type TermSetRow } from './TermSetDetail';
import { TermPresets } from './TermPresets';
import { TermSetList } from './TermSetList';
import { useRowSelection } from '../useRowSelection';

interface Props extends WizardProps {
    termSets: { id: number; name: string; terms: { id: number; name: string }[] }[];
}

/**
 * Step three. Names only, because a term's dates change every year while its name
 * does not, so the dates are asked for once a school year exists.
 *
 * The sets run down the left and the one being worked on fills the right.
 * Most schools have one or two sets of four or six terms, and a card holding
 * cards made that look far more complicated than it is.
 */
export default function TermSets({ termSets, ...wizard }: Props) {
    const [rows, setRows] = useState<TermSetRow[]>(() =>
        termSets.map((termSet) => ({
            ...toRows([termSet])[0],
            terms: toRows(termSet.terms),
        })),
    );
    const selection = useRowSelection(rows, setRows);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);

    const selected = selection.selected;

    const submit = () => {
        setProcessing(true);
        router.post(
            window.location.pathname,
            {
                term_sets: rows.map((row) => ({
                    ...toPayload([row])[0],
                    terms: toPayload(row.terms),
                })),
            },
            { onError: setErrors, onFinish: () => setProcessing(false) },
        );
    };

    return (
        <SetupShell {...wizard}>
            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    submit();
                }}
            >
                <TermPresets
                    onPick={(preset) =>
                        selection.add({
                            ...newRow(preset.name),
                            terms: preset.terms.map((term) => newRow(term)),
                        })
                    }
                />

                <MasterDetail
                    list={
                        <TermSetList
                            rows={rows}
                            selectedKey={selection.selectedKey}
                            errors={errors}
                            onReorder={setRows}
                            onSelect={selection.select}
                            onAdd={() => selection.add({ ...newRow(), terms: [newRow()] })}
                        />
                    }
                    detail={
                        selected === null ? (
                            <MasterDetailEmpty>
                                Add a set of terms to begin. Most schools need one, called something like Quarters or
                                Semesters.
                            </MasterDetailEmpty>
                        ) : (
                            <TermSetDetail
                                /* Keyed, so switching sets remounts the panel,
                                   which is what lets the name field focus
                                   itself on a set that was just added, and
                                   only on that one. */
                                key={selected.key}
                                row={selected}
                                index={rows.indexOf(selected)}
                                errors={errors}
                                autoFocusName={selected.key === selection.focusKey}
                                onChange={(next) => {
                                    setRows(replaceRow(rows, next));
                                    setErrors(
                                        withoutFixed(errors, `term_sets.${rows.indexOf(selected)}`, {
                                            name: next.name.trim() !== '',
                                            terms: next.terms.length > 0,
                                            ...Object.fromEntries(
                                                next.terms.map((term, at) => [
                                                    `terms.${at}.name`,
                                                    term.name.trim() !== '',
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

                <StepActions processing={processing} error={errors.term_sets} />
            </form>
        </SetupShell>
    );
}
