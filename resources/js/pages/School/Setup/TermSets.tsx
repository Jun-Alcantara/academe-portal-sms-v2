import { router } from '@inertiajs/react';
import { useState } from 'react';
import { Button, Card, Field, Input, ReorderableList } from '@/components/ui';
import { NameRows } from './NameRows';
import { newRow, removeRow, replaceRow, toPayload, toRows, type Row } from './rows';
import { SetupShell, type WizardProps } from './SetupShell';
import { StepActions } from './StepActions';

interface TermSetRow extends Row {
    terms: Row[];
}

interface Props extends WizardProps {
    termSets: { id: number; name: string; terms: { id: number; name: string }[] }[];
}

/**
 * Step three. Names only — a term's dates change every year while its name
 * does not, so the dates are asked for once a school year exists, two steps
 * further on.
 */
export default function TermSets({ termSets, ...wizard }: Props) {
    const [rows, setRows] = useState<TermSetRow[]>(() =>
        termSets.map((termSet) => ({
            ...toRows([termSet])[0],
            terms: toRows(termSet.terms),
        })),
    );
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);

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
            {
                onError: setErrors,
                onFinish: () => setProcessing(false),
            },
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
                <ReorderableList
                    items={rows}
                    itemKey={(row) => row.key}
                    onReorder={setRows}
                    label="Sets of terms"
                >
                    {(row, index) => (
                        <TermSetFields
                            row={row}
                            index={index}
                            errors={errors}
                            onChange={(next) => setRows(replaceRow(rows, next))}
                            onRemove={() => setRows(removeRow(rows, row.key))}
                        />
                    )}
                </ReorderableList>

                <div className="mt-3">
                    <Button
                        type="button"
                        variant="secondary"
                        onClick={() => setRows([...rows, { ...newRow(), terms: [newRow()] }])}
                    >
                        Add a set of terms
                    </Button>
                </div>

                <StepActions processing={processing} error={errors.term_sets} />
            </form>
        </SetupShell>
    );
}

function TermSetFields({
    row,
    index,
    errors,
    onChange,
    onRemove,
}: {
    row: TermSetRow;
    index: number;
    errors: Record<string, string>;
    onChange: (row: TermSetRow) => void;
    onRemove: () => void;
}) {
    return (
        <Card
            actions={
                <Button type="button" variant="ghost" size="sm" onClick={onRemove}>
                    Remove
                </Button>
            }
            title={
                <Field label="Name" htmlFor={`term-set-${row.key}`} error={errors[`term_sets.${index}.name`]}>
                    <Input
                        id={`term-set-${row.key}`}
                        value={row.name}
                        placeholder="Quarters"
                        hasError={Boolean(errors[`term_sets.${index}.name`])}
                        onChange={(event) => onChange({ ...row, name: event.target.value })}
                    />
                </Field>
            }
        >
            <NameRows
                rows={row.terms}
                onChange={(terms) => onChange({ ...row, terms })}
                label="Terms"
                placeholder="Q1"
                addLabel="Add a term"
                error={errors[`term_sets.${index}.terms`]}
            />
        </Card>
    );
}
