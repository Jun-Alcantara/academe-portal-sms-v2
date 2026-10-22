import { Checkbox, Radio } from '@/components/ui';
import { inputId, Wrapped, type AnswerProps as Props } from './answerParts';

/** Either-or options, one of which is picked. */
export function RadioAnswer({ field, value, error, onChange }: Props) {
    return (
        <Wrapped field={field} error={error}>
            <div className="space-y-2">
                {field.options.map((option) => (
                    <Radio
                        key={option}
                        id={`${inputId(field)}-${option}`}
                        name={field.key}
                        label={option}
                        checked={value === option}
                        onChange={() => onChange(option)}
                    />
                ))}
            </div>
        </Wrapped>
    );
}

/** Tick boxes: one on its own, or several to tick any of. */
export function CheckboxAnswer({ field, value, error, onChange }: Props) {
    if (field.options.length === 0) {
        return (
            <div>
                <Checkbox
                    id={inputId(field)}
                    label={field.label}
                    help={error ?? field.helpText ?? undefined}
                    checked={value === true}
                    onChange={(event) => onChange(event.target.checked)}
                />
            </div>
        );
    }

    const ticked = Array.isArray(value) ? value : [];

    return (
        <Wrapped field={field} error={error}>
            <div className="space-y-2">
                {field.options.map((option) => (
                    <Checkbox
                        key={option}
                        id={`${inputId(field)}-${option}`}
                        label={option}
                        checked={ticked.includes(option)}
                        onChange={(event) =>
                            onChange(
                                event.target.checked
                                    ? [...ticked, option]
                                    : ticked.filter((chosen) => chosen !== option),
                            )
                        }
                    />
                ))}
            </div>
        </Wrapped>
    );
}
