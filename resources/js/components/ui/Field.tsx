import type { ReactNode } from 'react';

export interface FieldProps {
    label: string;
    htmlFor: string;
    /** Guidance shown under the field. Hidden while an error is showing. */
    help?: ReactNode;
    /** When set, the field is drawn in its error state and this is shown instead of `help`. */
    error?: ReactNode;
    required?: boolean;
    children: ReactNode;
}

/**
 * The label, help text and error message that wrap every form control.
 * Controls are not used bare. They go inside a Field so spacing and the
 * error state stay the same everywhere.
 */
export function Field({ label, htmlFor, help, error, required, children }: FieldProps) {
    return (
        <div>
            <label htmlFor={htmlFor} className="text-foreground mb-1.5 block text-sm font-medium">
                {label}
                {required && (
                    <span className="text-destructive ms-0.5" aria-hidden="true">
                        *
                    </span>
                )}
            </label>

            {children}

            {error ? (
                <p className="text-destructive mt-1.5 text-xs">{error}</p>
            ) : help ? (
                <p className="text-muted-foreground mt-1.5 text-xs">{help}</p>
            ) : null}
        </div>
    );
}

/**
 * Single-line controls share one fixed height so they line up with each other
 * in a grid. Padding alone will not do it: a file input is taller than a text
 * input because of the button the browser draws inside it, and a select is
 * sized by its own arrow. Textarea is the exception, because it keeps growing by rows.
 */
export const singleLineClasses = (hasError = false) => `${controlClasses(hasError)} h-9`;

/** Shared look for every box-shaped control: text, select, date, textarea. */
export const controlClasses = (hasError = false) =>
    [
        'bg-surface text-foreground placeholder:text-muted-foreground-2 block w-full rounded-lg px-3 py-2 text-sm',
        'ring-1 ring-inset transition-colors',
        'focus:outline-2 focus:outline-offset-0',
        'disabled:cursor-not-allowed disabled:opacity-50',
        hasError
            ? 'ring-destructive focus:outline-destructive'
            : 'ring-surface-line focus:outline-primary',
    ].join(' ');
