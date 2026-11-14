/**
 * The glyphs the school's lists use, in one place so adding a row looks
 * the same on every screen, removing one looks the same as removing
 * anything else, and opening one looks the same as opening anything else.
 */
export function PlusIcon() {
    return (
        <svg
            viewBox="0 0 20 20"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.75"
            strokeLinecap="round"
            className="size-4"
            aria-hidden="true"
        >
            <path d="M10 5v10M5 10h10" />
        </svg>
    );
}

export function TrashIcon() {
    return (
        <svg
            viewBox="0 0 20 20"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.5"
            strokeLinecap="round"
            strokeLinejoin="round"
            className="size-4"
            aria-hidden="true"
        >
            <path d="M3.5 5.5h13M8 5.5V4a.5.5 0 0 1 .5-.5h3a.5.5 0 0 1 .5.5v1.5" />
            <path d="M5.5 5.5 6 16a.5.5 0 0 0 .5.5h7A.5.5 0 0 0 14 16l.5-10.5" />
            <path d="M8.5 9v4.5M11.5 9v4.5" />
        </svg>
    );
}

/** For something that stops changing at some point, such as the school code. */
export function LockIcon() {
    return (
        <svg
            viewBox="0 0 20 20"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.5"
            strokeLinecap="round"
            strokeLinejoin="round"
            className="size-3.5 shrink-0"
            aria-hidden="true"
        >
            <rect x="4.5" y="9" width="11" height="8" rx="1.5" />
            <path d="M7 9V6.5a3 3 0 0 1 6 0V9" />
        </svg>
    );
}

/** For a note worth noticing that is not a warning, such as "you can change this later". */
export function InfoIcon() {
    return (
        <svg
            viewBox="0 0 20 20"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.5"
            strokeLinecap="round"
            strokeLinejoin="round"
            className="size-4 shrink-0"
            aria-hidden="true"
        >
            <circle cx="10" cy="10" r="7.5" />
            <path d="M10 9v4.5" />
            <path d="M10 6.25h.01" />
        </svg>
    );
}
