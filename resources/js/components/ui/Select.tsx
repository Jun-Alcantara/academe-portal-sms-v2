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
    return (
        <select className={`${singleLineClasses(hasError)} pe-8`} {...rest}>
            {placeholder && (
                <option value="" disabled>
                    {placeholder}
                </option>
            )}
            {options.map((option) => (
                <option key={option.value} value={option.value}>
                    {option.label}
                </option>
            ))}
        </select>
    );
}
