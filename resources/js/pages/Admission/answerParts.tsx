import type { ReactNode } from 'react';
import { Field } from '@/components/ui';
import type { Answer, FormField } from './types';

export interface Choice {
    value: string;
    label: string;
}

/** What every kind of answer is drawn from. */
export interface AnswerProps {
    field: FormField;
    value: Answer;
    error?: string;
    /** The choices of a field whose list comes from the school, such as its grade levels. */
    choices?: Choice[];
    placesUrl: string;
    /** Where a document is uploaded. Null on a draft's preview, which takes none. */
    documentsUrl: string | null;
    onChange: (value: Answer) => void;
}

/** The label, help and error around one answer. */
export function Wrapped({
    field,
    error,
    children,
}: {
    field: FormField;
    error?: string;
    children: ReactNode;
}) {
    return (
        <Field
            label={field.label}
            htmlFor={inputId(field)}
            required={field.required}
            help={field.helpText ?? undefined}
            error={error}
        >
            {children}
        </Field>
    );
}

export function inputId(field: FormField): string {
    return `answer-${field.key}`;
}
