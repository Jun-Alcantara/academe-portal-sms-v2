import { useState } from 'react';
import { Button, Field, Input, Select } from '@/components/ui';
import { FieldSwitches } from './FieldSwitches';
import { ShowIfEditor } from './ShowIfEditor';
import {
    splitOptions,
    TYPE_LABELS,
    TYPED_CHOICES,
    type Choice,
    type PictureField,
    type PictureGroup,
} from './types';

/**
 * Everything about one question that the school may change.
 *
 * A system question keeps its kind, its choices, and stays on and
 * required; only its wording changes. A question the school added can
 * change kind, and can be removed.
 */
export function FieldEditor({
    field,
    groups,
    addableTypes,
    studentCategories,
    errorFor,
    onChange,
    onRemove,
}: {
    field: PictureField;
    groups: PictureGroup[];
    addableTypes: string[];
    studentCategories: Choice[];
    errorFor: (part: string) => string | undefined;
    onChange: (field: PictureField) => void;
    onRemove: () => void;
}) {
    // Held as typed, so a comma just pressed is not tidied away mid-word.
    const [optionsText, setOptionsText] = useState(field.options.join(', '));
    const set = (changes: Partial<PictureField>) => onChange({ ...field, ...changes });
    const id = (part: string) => `field-${field.key}-${part}`;

    return (
        <div className="@container space-y-4 pt-3">
            <div className="grid gap-3 @lg:grid-cols-2">
                <Field label="Question" htmlFor={id('label')} required error={errorFor('label')}>
                    <Input
                        id={id('label')}
                        value={field.label}
                        hasError={Boolean(errorFor('label'))}
                        onChange={(event) => set({ label: event.target.value })}
                    />
                </Field>

                <Field label="Kind of answer" htmlFor={id('type')} error={errorFor('type')}>
                    {field.custom ? (
                        <Select
                            id={id('type')}
                            value={field.type}
                            options={addableTypes.map((type) => ({
                                value: type,
                                label: TYPE_LABELS[type] ?? type,
                            }))}
                            onChange={(event) => set({ type: event.target.value })}
                        />
                    ) : (
                        <Input
                            id={id('type')}
                            value={TYPE_LABELS[field.type] ?? field.type}
                            disabled
                        />
                    )}
                </Field>
            </div>

            {TYPED_CHOICES.includes(field.type) && (
                <Field
                    label="Choices"
                    htmlFor={id('options')}
                    help={
                        field.system
                            ? 'These choices are part of the standard form.'
                            : field.type === 'checkbox'
                              ? 'Separate them with commas. Leave empty for a single tick box.'
                              : 'Separate them with commas, such as: Yes, No'
                    }
                    error={errorFor('options')}
                >
                    <Input
                        id={id('options')}
                        value={optionsText}
                        disabled={field.system}
                        hasError={Boolean(errorFor('options'))}
                        onChange={(event) => {
                            setOptionsText(event.target.value);
                            set({ options: splitOptions(event.target.value) });
                        }}
                    />
                </Field>
            )}

            <div className="grid gap-3 @lg:grid-cols-2">
                <Field
                    label="Help text"
                    htmlFor={id('help')}
                    help="Shown under the question. Optional."
                >
                    <Input
                        id={id('help')}
                        value={field.helpText}
                        onChange={(event) => set({ helpText: event.target.value })}
                    />
                </Field>

                <Field label="Width" htmlFor={id('width')}>
                    <Select
                        id={id('width')}
                        value={field.width}
                        options={[
                            { value: 'half', label: 'Half a row' },
                            { value: 'full', label: 'A whole row' },
                        ]}
                        onChange={(event) =>
                            set({ width: event.target.value as PictureField['width'] })
                        }
                    />
                </Field>
            </div>

            <FieldSwitches field={field} onChange={set} />

            <ShowIfEditor
                field={field}
                groups={groups}
                studentCategories={studentCategories}
                error={errorFor('showIf')}
                onChange={(showIf) => set({ showIf })}
            />

            {field.custom && (
                <Button type="button" variant="ghost-destructive" size="sm" onClick={onRemove}>
                    Remove this question
                </Button>
            )}
        </div>
    );
}
