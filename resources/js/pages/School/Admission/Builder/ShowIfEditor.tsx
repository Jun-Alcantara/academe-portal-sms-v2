import { Field, Select } from '@/components/ui';
import { choicesOf, ruleTargets, type Choice, type PictureField, type PictureGroup } from './types';

/**
 * "Show this question only when…": another question with choices, and the
 * choice that makes this one appear. Left empty, the question always shows.
 */
export function ShowIfEditor({
    field,
    groups,
    studentCategories,
    error,
    onChange,
}: {
    field: PictureField;
    groups: PictureGroup[];
    studentCategories: Choice[];
    error?: string;
    onChange: (showIf: PictureField['showIf']) => void;
}) {
    const targets = ruleTargets(groups, field.key);
    const target = targets.find((candidate) => candidate.key === field.showIf?.field);
    const choices = choicesOf(target, studentCategories);

    return (
        <div className="grid gap-3 @lg:grid-cols-2">
            <Field
                label="Show only when"
                htmlFor={`show-if-${field.key}`}
                help="Leave this as Always to show the question to everyone."
                error={error}
            >
                <Select
                    id={`show-if-${field.key}`}
                    value={field.showIf?.field ?? ''}
                    options={[
                        { value: '', label: 'Always' },
                        ...targets.map((candidate) => ({
                            value: candidate.key,
                            label: candidate.label || 'Untitled question',
                        })),
                    ]}
                    onChange={(event) =>
                        onChange(
                            event.target.value === ''
                                ? null
                                : { field: event.target.value, equals: '' },
                        )
                    }
                />
            </Field>

            {field.showIf !== null && (
                <Field label="Is answered" htmlFor={`show-if-equals-${field.key}`}>
                    <Select
                        id={`show-if-equals-${field.key}`}
                        value={field.showIf.equals}
                        placeholder="Choose an answer"
                        options={choices}
                        onChange={(event) =>
                            onChange({
                                field: field.showIf?.field ?? '',
                                equals: event.target.value,
                            })
                        }
                    />
                </Field>
            )}
        </div>
    );
}
