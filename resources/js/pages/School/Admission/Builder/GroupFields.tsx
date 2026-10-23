import { useState } from 'react';
import { Button, MasterDetailPane, ReorderableList } from '@/components/ui';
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
}: {
    group: PictureGroup;
    /** Its place in the form, which is how errors are keyed. */
    index: number;
    groups: PictureGroup[];
    addableTypes: string[];
    studentCategories: Choice[];
    errors: Record<string, string>;
    onChange: (fields: PictureField[]) => void;
}) {
    const [openKey, setOpenKey] = useState<string | null>(null);
    const errorAt = (fieldIndex: number, part?: string) =>
        errors[`groups.${index}.fields.${fieldIndex}${part ? `.${part}` : ''}`];

    const replace = (next: PictureField) =>
        onChange(group.fields.map((field) => (field.key === next.key ? next : field)));

    return (
        <MasterDetailPane
            title={group.label}
            actions={
                <Button
                    type="button"
                    variant="ghost-primary"
                    size="sm"
                    onClick={() => {
                        const field = newField();
                        onChange([...group.fields, field]);
                        setOpenKey(field.key);
                    }}
                >
                    Add a question
                </Button>
            }
        >
            <ReorderableList
                items={group.fields}
                itemKey={(field) => field.key}
                onReorder={onChange}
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
                                onChange(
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
