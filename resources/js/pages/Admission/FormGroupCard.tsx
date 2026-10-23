import { Card } from '@/components/ui';
import { AnswerField } from './AnswerField';
import type { Choice } from './answerParts';
import { isShown, type Answer, type Answers, type FieldType, type FormGroup } from './types';

const widths: Record<'full' | 'half', string> = {
    full: 'sm:col-span-2',
    half: '',
};

/** One group of the form, its fields two to a row on a wide screen and one on a phone. */
export function FormGroupCard({
    group,
    asked,
    answers,
    errors,
    choicesFor,
    placesUrl,
    documentsUrl,
    onAnswer,
}: {
    group: FormGroup;
    /** The key of every field the form asks, for show-only-if rules. */
    asked: Set<string>;
    answers: Answers;
    errors: Record<string, string>;
    /** The school's own lists, for the fields that choose from them. */
    choicesFor: (type: FieldType) => Choice[] | undefined;
    placesUrl: string;
    documentsUrl: string | null;
    onAnswer: (key: string, value: Answer) => void;
}) {
    const shown = group.fields.filter((field) => isShown(field, answers, asked));

    if (shown.length === 0) {
        return null;
    }

    return (
        <Card title={group.label}>
            <div className="grid gap-4 sm:grid-cols-2">
                {shown.map((field) => (
                    <div key={field.key} className={widths[field.width]}>
                        <AnswerField
                            field={field}
                            value={answers[field.key] ?? null}
                            error={errors[`answers.${field.key}`]}
                            choices={choicesFor(field.type)}
                            placesUrl={placesUrl}
                            documentsUrl={documentsUrl}
                            onChange={(value) => onAnswer(field.key, value)}
                        />
                    </div>
                ))}
            </div>
        </Card>
    );
}
