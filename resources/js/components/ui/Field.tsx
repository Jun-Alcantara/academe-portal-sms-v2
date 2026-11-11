import type { ReactNode } from 'react';

export interface FieldProps {
    label: string;
    htmlFor: string;
    /** Guidance shown under the field. Hidden while an error is showing. */
    help?: ReactNode;
    /** When set, the field is drawn in its error state and this is shown instead of `help`. */
    error?: ReactNode;
    required?: boolean;
    /** `side` puts the label in a column on the left, for short forms in a narrow card. */
    layout?: FieldLayout;
    children: ReactNode;
}

type FieldLayout = 'stacked' | 'side';

/*
 * On a phone the side layout falls back to stacked: a label column there
 * would leave the control too narrow to type into.
 */
const layouts: Record<FieldLayout, { wrapper: string; label: string; control: string }> = {
    stacked: { wrapper: '', label: 'mb-1.5', control: '' },
    side: {
        wrapper: 'sm:grid sm:grid-cols-3 sm:gap-x-6',
        label: 'mb-1.5 sm:mb-0 sm:pt-2',
        control: 'sm:col-span-2',
    },
};

/**
 * The label, help text and error message that wrap every form control.
 * Controls are not used bare. They go inside a Field so spacing and the
 * error state stay the same everywhere.
 */
export function Field({
    label,
    htmlFor,
    help,
    error,
    required,
    layout = 'stacked',
    children,
}: FieldProps) {
    const classes = layouts[layout];

    return (
        <div className={classes.wrapper}>
            <label
                htmlFor={htmlFor}
                className={`text-foreground block text-sm font-medium ${classes.label}`}
            >
                {label}
                {required && (
                    <span className="text-destructive ms-0.5" aria-hidden="true">
                        *
                    </span>
                )}
            </label>

            <div className={classes.control}>
                {children}

                {error ? (
                    <p className="text-destructive mt-1.5 text-xs">{error}</p>
                ) : help ? (
                    <p className="text-muted-foreground mt-1.5 text-xs">{help}</p>
                ) : null}
            </div>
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

/**
 * Shared look for every box-shaped control: text, select, date, textarea.
 *
 * A white box with a visible grey edge, so an empty field reads as a place
 * to type at a glance. A grey fill with no edge was taken for a plain bar:
 * people looked straight past it, or read its hint text as a value.
 */
export const controlClasses = (hasError = false) =>
    [
        'bg-layer text-foreground placeholder:text-placeholder block w-full rounded-lg px-3 py-2 text-sm',
        'shadow-2xs ring-1 ring-inset transition-colors',
        'focus:outline-2 focus:outline-offset-0',
        'disabled:bg-surface disabled:cursor-not-allowed disabled:opacity-60',
        hasError
            ? 'ring-destructive focus:outline-destructive'
            : 'ring-line-3 hover:ring-line-4 focus:outline-primary',
    ].join(' ');
