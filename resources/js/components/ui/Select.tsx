import type { SelectHTMLAttributes } from 'react';
import { singleLineClasses } from './Field';

interface Option {
    value: string;
    label: string;
}

type SelectProps = Omit<SelectHTMLAttributes<HTMLSelectElement>, 'className' | 'children'> & {
    options: Option[];
    /** Shown first, greyed, when nothing is chosen yet. */
    placeholder?: string;
    hasError?: boolean;
};

/** A picker with one choice. Uses the browser's own menu, so it behaves natively on phones. */
export function Select({ options, placeholder, hasError, ...rest }: SelectProps) {
    // Nothing chosen yet: the "Choose…" line is drawn as light as a text box's example text.
    const unchosen = placeholder !== undefined && (rest.value ?? rest.defaultValue ?? '') === '';

    return (
        <select className={`${singleLineClasses(hasError)} pe-8 ${unchosen ? 'text-placeholder!' : ''}`} {...rest}>
            {placeholder && (
                <option value="" disabled>
                    {placeholder}
                </option>
            )}
            {options.map((option) => (
                <option key={option.value} value={option.value} className="text-foreground">
                    {option.label}
                </option>
            ))}
        </select>
    );
}
