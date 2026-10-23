import { useState } from 'react';
import { Button, Field, Input, MasterDetailPane, ReorderableList } from '@/components/ui';
import { FieldEditor } from './FieldEditor';
import { FieldRow } from './FieldRow';
import { hasDeadRule, newField, type Choice, type PictureField, type PictureGroup } from './types';

/**
 * The open group's questions, in the order parents see them. Drag a row to
 * move it; Edit opens everything about it beneath.
 */
export function GroupFields({
    group,
    index,
    groups,
    addableTypes,
    studentCategories,
    errors,
    onChange,
    onRemove,
}: {
    group: PictureGroup;
    /** Its place in the form, which is how errors are keyed. */
    index: number;
    groups: PictureGroup[];
    addableTypes: string[];
    studentCategories: Choice[];
    errors: Record<string, string>;
    onChange: (group: PictureGroup) => void;
    /** Only for a group the school added. */
    onRemove: () => void;
}) {
    const [openKey, setOpenKey] = useState<string | null>(null);
    const errorAt = (fieldIndex: number, part?: string) =>
        errors[`groups.${index}.fields.${fieldIndex}${part ? `.${part}` : ''}`];

    const setFields = (fields: PictureField[]) => onChange({ ...group, fields });
    const replace = (next: PictureField) =>
        setFields(group.fields.map((field) => (field.key === next.key ? next : field)));

    return (
        <MasterDetailPane
            title={group.label || 'New group'}
            actions={
                <Button
                    type="button"
                    variant="ghost-primary"
                    size="sm"
                    onClick={() => {
                        const field = newField();
                        setFields([...group.fields, field]);
                        setOpenKey(field.key);
                    }}
                >
                    Add a question
                </Button>
            }
        >
            <div className="mb-4 flex flex-wrap items-end gap-3">
                <div className="min-w-56 grow">
                    <Field
                        label="Group name"
                        htmlFor={`group-${group.key}-label`}
                        required
                        error={errors[`groups.${index}.label`]}
                    >
                        <Input
                            id={`group-${group.key}-label`}
                            value={group.label}
                            autoFocus={group.custom && group.label === ''}
                            hasError={Boolean(errors[`groups.${index}.label`])}
                            onChange={(event) => onChange({ ...group, label: event.target.value })}
                        />
                    </Field>
                </div>

                {group.custom && (
                    <Button type="button" variant="ghost-destructive" size="sm" onClick={onRemove}>
                        Remove this group
                    </Button>
                )}
            </div>

            {group.fields.length === 0 && (
                <p className="text-muted-foreground py-2 text-sm">
                    No questions yet. A group with none is not shown to parents.
                </p>
            )}

            <ReorderableList
                items={group.fields}
                itemKey={(field) => field.key}
                onReorder={setFields}
                label={`Questions in ${group.label}`}
            >
                {(field, fieldIndex) => (
                    <FieldRow
                        field={field}
                        open={openKey === field.key}
                        hasError={Object.keys(errors).some((key) =>
                            key.startsWith(`groups.${index}.fields.${fieldIndex}`),
                        )}
                        deadRule={hasDeadRule(field, groups)}
                        onToggle={() => setOpenKey(openKey === field.key ? null : field.key)}
                    >
                        {errorAt(fieldIndex) && (
                            <p className="text-destructive pt-2 text-xs">{errorAt(fieldIndex)}</p>
                        )}
                        <FieldEditor
                            field={field}
                            groups={groups}
                            addableTypes={addableTypes}
                            studentCategories={studentCategories}
                            errorFor={(part) => errorAt(fieldIndex, part)}
                            onChange={replace}
                            onRemove={() =>
                                setFields(
                                    group.fields.filter((candidate) => candidate.key !== field.key),
                                )
                            }
                        />
                    </FieldRow>
                )}
            </ReorderableList>
        </MasterDetailPane>
    );
}
