import { router } from '@inertiajs/react';
import { useState } from 'react';
import { Alert, Button, Card, Field, Input, ReorderableList, Select } from '@/components/ui';
import { NameRows } from './NameRows';
import { newRow, removeRow, replaceRow, toPayload, toRows, type Row } from './rows';
import { SetupShell, type WizardProps } from './SetupShell';
import { StepActions } from './StepActions';

interface CategoryRow extends Row {
    termSetId: string;
    gradeLevels: Row[];
}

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
 * the list being in the right order is the point of the screen, not a
 * nicety.
 */
export default function GradeLevels({ categories, termSets, ...wizard }: Props) {
    const [rows, setRows] = useState<CategoryRow[]>(() =>
        categories.map((category) => ({
            ...toRows([category])[0],
            termSetId: category.term_set_id === null ? '' : String(category.term_set_id),
            gradeLevels: toRows(category.grade_levels),
        })),
    );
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

    return (
        <SetupShell {...wizard}>
            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    submit();
                }}
            >
                <Alert tone="info" title="Lowest at the top">
                    Drag the groups and the grade levels inside them into the order students move
                    through. That order is how the system works out a student&rsquo;s next grade
                    level, and the very last one is where they graduate.
                </Alert>

                <div className="mt-4">
                    <ReorderableList
                        items={rows}
                        itemKey={(row) => row.key}
                        onReorder={setRows}
                        label="Grade level groups"
                    >
                        {(row, index) => (
                            <CategoryFields
                                row={row}
                                index={index}
                                termSets={termSets}
                                errors={errors}
                                onChange={(next) => setRows(replaceRow(rows, next))}
                                onRemove={() => setRows(removeRow(rows, row.key))}
                            />
                        )}
                    </ReorderableList>
                </div>

                <div className="mt-3">
                    <Button
                        type="button"
                        variant="secondary"
                        onClick={() =>
                            setRows([
                                ...rows,
                                { ...newRow(), termSetId: '', gradeLevels: [newRow()] },
                            ])
                        }
                    >
                        Add a group
                    </Button>
                </div>

                <StepActions processing={processing} error={errors.categories} />
            </form>
        </SetupShell>
    );
}

function CategoryFields({
    row,
    index,
    termSets,
    errors,
    onChange,
    onRemove,
}: {
    row: CategoryRow;
    index: number;
    termSets: Props['termSets'];
    errors: Record<string, string>;
    onChange: (row: CategoryRow) => void;
    onRemove: () => void;
}) {
    const field = (name: string) => errors[`categories.${index}.${name}`];

    return (
        <Card
            actions={
                <Button type="button" variant="ghost" size="sm" onClick={onRemove}>
                    Remove
                </Button>
            }
        >
            <div className="grid gap-4 sm:grid-cols-2">
                <Field label="Group name" htmlFor={`category-${row.key}`} error={field('name')}>
                    <Input
                        id={`category-${row.key}`}
                        value={row.name}
                        placeholder="Elementary"
                        hasError={Boolean(field('name'))}
                        onChange={(event) => onChange({ ...row, name: event.target.value })}
                    />
                </Field>

                <Field
                    label="Terms it follows"
                    htmlFor={`category-terms-${row.key}`}
                    error={field('term_set_id')}
                    help="Every grade level in this group runs on these terms."
                >
                    <Select
                        id={`category-terms-${row.key}`}
                        value={row.termSetId}
                        placeholder="Choose a set of terms"
                        hasError={Boolean(field('term_set_id'))}
                        options={termSets.map((termSet) => ({
                            value: String(termSet.id),
                            label: termSet.name,
                        }))}
                        onChange={(event) => onChange({ ...row, termSetId: event.target.value })}
                    />
                </Field>
            </div>

            <div className="mt-4">
                <p className="text-foreground mb-1.5 text-sm font-medium">Grade levels</p>
                <NameRows
                    rows={row.gradeLevels}
                    onChange={(gradeLevels) => onChange({ ...row, gradeLevels })}
                    label="Grade levels"
                    placeholder="Grade 1"
                    addLabel="Add a grade level"
                    error={field('grade_levels')}
                />
            </div>
        </Card>
    );
}
