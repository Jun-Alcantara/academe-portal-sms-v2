import type { InputHTMLAttributes, TextareaHTMLAttributes } from 'react';
import { controlClasses, singleLineClasses } from './Field';

type InputProps = Omit<InputHTMLAttributes<HTMLInputElement>, 'className'> & {
    hasError?: boolean;
};

/** Single-line text. Also covers email, number, search and the rest via `type`. */
export function Input({ hasError, ...rest }: InputProps) {
    return <input className={singleLineClasses(hasError)} {...rest} />;
}

/** A date. Uses the browser's own date picker, so no extra library is needed. */
export function DateInput({ hasError, ...rest }: InputProps) {
    return <input type="date" className={singleLineClasses(hasError)} {...rest} />;
}

type TextareaProps = Omit<TextareaHTMLAttributes<HTMLTextAreaElement>, 'className'> & {
    hasError?: boolean;
};

/** Long text, several lines. The one control that is not a fixed height. */
export function Textarea({ hasError, rows = 3, ...rest }: TextareaProps) {
    return <textarea rows={rows} className={controlClasses(hasError)} {...rest} />;
}

/**
 * A file to upload, styled around the browser's own file input.
 *
 * The vertical padding is dropped to nothing so the button the browser draws
 * inside can sit in the middle of the fixed height, instead of pushing the
 * control taller than every other field beside it.
 */
export function FileInput({ hasError, ...rest }: InputProps) {
    return (
        <input
            type="file"
            className={[
                singleLineClasses(hasError),
                'py-0 ps-1.5',
                'file:bg-muted file:text-foreground file:me-3 file:rounded-md file:border-0 file:px-3 file:py-1 file:text-xs file:font-medium',
                'hover:file:bg-muted-hover file:cursor-pointer',
            ].join(' ')}
            {...rest}
        />
    );
}
