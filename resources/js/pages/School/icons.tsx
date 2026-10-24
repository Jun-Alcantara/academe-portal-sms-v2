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

export function EyeIcon() {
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
            <path d="M1.75 10S4.75 4.25 10 4.25 18.25 10 18.25 10 15.25 15.75 10 15.75 1.75 10 1.75 10Z" />
            <circle cx="10" cy="10" r="2.5" />
        </svg>
    );
}
