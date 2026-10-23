import type { ReactNode } from 'react';
import { Input, Select } from '@/components/ui';
import { AddressField } from './AddressField';
import { inputId, Wrapped, type AnswerProps as Props } from './answerParts';
import { CheckboxAnswer, RadioAnswer } from './ChoiceAnswers';
import { FileAnswer } from './FileAnswer';
import type { AddressAnswer, Answer, FieldType } from './types';

/** One question of the form, drawn by what kind of answer it takes. */
export function AnswerField(props: Props) {
    return renderers[props.field.type](props);
}

const text = (inputType: 'text' | 'email' | 'date') =>
    function TextAnswer({ field, value, error, onChange }: Props) {
        return (
            <Wrapped field={field} error={error}>
                <Input
                    id={inputId(field)}
                    type={inputType}
                    value={typeof value === 'string' ? value : ''}
                    autoComplete={inputType === 'email' ? 'email' : undefined}
                    max={field.key === 'birthdate' ? today() : undefined}
                    hasError={Boolean(error)}
                    onChange={(event) => onChange(event.target.value)}
                />
            </Wrapped>
        );
    };

function SelectAnswer({ field, value, error, choices, onChange }: Props) {
    const options = choices ?? field.options.map((option) => ({ value: option, label: option }));

    return (
        <Wrapped field={field} error={error}>
            <Select
                id={inputId(field)}
                value={typeof value === 'string' ? value : ''}
                placeholder={options.length === 0 ? 'Nothing to choose yet' : 'Choose one'}
                disabled={options.length === 0}
                options={options}
                hasError={Boolean(error)}
                onChange={(event) => onChange(event.target.value)}
            />
        </Wrapped>
    );
}

function AddressAnswerField({ field, value, error, placesUrl, onChange }: Props) {
    return (
        <AddressField
            id={inputId(field)}
            label={field.label}
            required={field.required}
            value={isAddress(value) ? value : null}
            error={error}
            placesUrl={placesUrl}
            onChange={onChange}
        />
    );
}

const renderers: Record<FieldType, (props: Props) => ReactNode> = {
    text: text('text'),
    email: text('email'),
    date: text('date'),
    select: SelectAnswer,
    radio: RadioAnswer,
    checkbox: CheckboxAnswer,
    address: AddressAnswerField,
    file: FileAnswer,
    school_year: SelectAnswer,
    level_category: SelectAnswer,
    grade_level: SelectAnswer,
    student_category: SelectAnswer,
};

function isAddress(value: Answer): value is AddressAnswer {
    return typeof value === 'object' && value !== null && !Array.isArray(value);
}

function today(): string {
    return new Date().toISOString().slice(0, 10);
}
