import type { ReactNode, Ref } from 'react';

interface PillButtonProps {
    /** A small picture before the words, such as a mini progress meter. */
    leading?: ReactNode;
    label: string;
    /** Quieter words after the label, such as "2 of 5 done". */
    detail?: string;
    /** What pressing it does, in a word or two: "Show". */
    actionLabel: string;
    onClick: () => void;
    ref?: Ref<HTMLButtonElement>;
}

/**
 * A small rounded button standing in for a panel someone has put away.
 *
 * Hiding a panel should never lose track of it. The pill keeps its gist in
 * view (a count, a meter) at a fraction of the size, and one press brings
 * the whole panel back. It takes a ref so that focus can be put on it right
 * after the panel it replaces disappears.
 */
export function PillButton({ leading, label, detail, actionLabel, onClick, ref }: PillButtonProps) {
    return (
        <button
            ref={ref}
            type="button"
            onClick={onClick}
            className="bg-card ring-card-line text-foreground hover:ring-primary-200 focus-visible:outline-primary inline-flex max-w-full items-center gap-2.5 rounded-full py-1.5 pr-1.5 pl-3 text-[0.8125rem] shadow-xs ring-1 transition-shadow focus-visible:outline-2 focus-visible:outline-offset-2 dark:hover:ring-primary-800"
        >
            {leading}
            <span className="min-w-0 text-left">
                <span className="font-bold">{label}</span>
                {detail && <span className="text-muted-foreground-1"> · {detail}</span>}
            </span>
            <span className="bg-primary-50 text-primary-700 ring-primary-200 inline-flex shrink-0 items-center gap-1 rounded-full px-2.5 py-0.5 font-bold ring-1 ring-inset dark:bg-primary-950/60 dark:text-primary-300 dark:ring-primary-800">
                {actionLabel}
                <svg
                    className="size-3.5"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="2"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    aria-hidden="true"
                >
                    <path d="M6 9l6 6 6-6" />
                </svg>
            </span>
        </button>
    );
}
