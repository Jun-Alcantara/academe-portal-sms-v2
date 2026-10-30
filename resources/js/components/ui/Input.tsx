import type { InputHTMLAttributes, TextareaHTMLAttributes } from 'react';
import { controlClasses, singleLineClasses } from './Field';

type InputProps = Omit<InputHTMLAttributes<HTMLInputElement>, 'className'> & {
    hasError?: boolean;
};

/** Single-line text. Also covers email, number, search and the rest via `type`. */
export function Input({ hasError, ...rest }: InputProps) {
    return <input className={singleLineClasses(hasError)} {...rest} />;
}

/**
 * A search box: filled, with a magnifying glass, and no label of its own, so
 * pass `aria-label`. Grows to fill the row it sits in, up to a comfortable
 * width; `fullWidth` lets it take the whole row, for a search that is the
 * page's main job.
 */
export function SearchInput({
    hasError,
    fullWidth = false,
    ...rest
}: Omit<InputProps, 'type'> & { fullWidth?: boolean }) {
    return (
        <div className={`relative min-w-0 grow basis-64 ${fullWidth ? '' : 'max-w-xl'}`}>
            <svg
                className="text-muted-foreground pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2"
                xmlns="http://www.w3.org/2000/svg"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth="2"
                strokeLinecap="round"
                strokeLinejoin="round"
                aria-hidden="true"
            >
                <circle cx="11" cy="11" r="8" />
                <path d="m21 21-4.3-4.3" />
            </svg>
            <input type="search" className={`${singleLineClasses(hasError)} ps-9`} {...rest} />
        </div>
    );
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
