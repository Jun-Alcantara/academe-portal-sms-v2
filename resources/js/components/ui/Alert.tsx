import type { ReactNode } from 'react';

type Tone = 'success' | 'warning' | 'error' | 'info';

interface AlertProps {
    tone: Tone;
    title: string;
    children?: ReactNode;
    /** A small picture before the words, such as a light bulb on a tip. */
    icon?: ReactNode;
    /** Shows a dismiss button. The caller decides what dismissing does. */
    onDismiss?: () => void;
}

/*
 * Preline's token set has a colour for "destructive" but none for success or
 * warning, so those two use Tailwind's own palette with explicit dark values.
 * If a success/warning token is ever added, these are the lines to change.
 */
const tones: Record<Tone, string> = {
    success:
        'bg-emerald-50 text-emerald-900 ring-emerald-200 dark:bg-emerald-950 dark:text-emerald-100 dark:ring-emerald-900',
    warning:
        'bg-amber-50 text-amber-900 ring-amber-200 dark:bg-amber-950 dark:text-amber-100 dark:ring-amber-900',
    error: 'bg-destructive/10 text-destructive ring-destructive/30',
    info: 'bg-muted text-foreground ring-border',
};

export function Alert({ tone, title, children, icon, onDismiss }: AlertProps) {
    return (
        <div
            className={`flex items-start gap-3 rounded-lg px-3 py-2.5 text-sm ring-1 ring-inset ${tones[tone]}`}
            role={tone === 'error' ? 'alert' : 'status'}
        >
            {/* Centred down the whole box, beside the title and the words alike. */}
            {icon && <span className="shrink-0 self-center">{icon}</span>}

            <div className="grow">
                <p className="font-medium">{title}</p>
                {children && <div className="mt-0.5 opacity-90">{children}</div>}
            </div>

            {onDismiss && (
                <button
                    type="button"
                    onClick={onDismiss}
                    aria-label="Dismiss"
                    className="shrink-0 opacity-60 transition-opacity hover:opacity-100"
                >
                    <svg
                        className="size-4"
                        xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="2"
                        strokeLinecap="round"
                        aria-hidden="true"
                    >
                        <path d="M18 6 6 18M6 6l12 12" />
                    </svg>
                </button>
            )}
        </div>
    );
}

/*
 * `inverse` is for a badge sitting on a bar filled with the scheme's colour,
 * such as an accordion line: a white label with the colour in its words, so
 * it reads clearly on the bar instead of clashing with it.
 */
type BadgeTone = Tone | 'neutral' | 'inverse';

const badgeTones: Record<BadgeTone, string> = {
    success: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900 dark:text-emerald-100',
    warning: 'bg-amber-100 text-amber-800 dark:bg-amber-900 dark:text-amber-100',
    error: 'bg-destructive text-destructive-foreground',
    info: 'bg-primary text-primary-foreground',
    neutral: 'bg-muted text-muted-foreground',
    inverse: 'bg-primary-foreground text-primary-700',
};

/** A small status label, e.g. Enrolled, Pending, Overdue. */
export function Badge({ tone = 'neutral', children }: { tone?: BadgeTone; children: ReactNode }) {
    return (
        <span
            className={`inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ${badgeTones[tone]}`}
        >
            {children}
        </span>
    );
}
