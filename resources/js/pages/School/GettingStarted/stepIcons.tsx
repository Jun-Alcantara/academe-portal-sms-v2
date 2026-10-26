import type { ReactNode } from 'react';
import type { StepKey } from './types';

/*
 * One picture per step, drawn on the same 24-unit outline grid as the rest
 * of the app's icons: an ID on a lanyard for staff, a receipt with a peso
 * sign for fees, a price tag for discounts, a banknote for payment, a
 * clipboard for admission and a chalkboard for sections.
 */
const PATHS: Record<StepKey, ReactNode> = {
    staff: (
        <>
            <path d="M9 2.8l3 3.6 3-3.6" />
            <rect x="5" y="6.4" width="14" height="14.6" rx="2" />
            <circle cx="12" cy="11.8" r="2.3" />
            <path d="M8.3 18c.7-1.8 2.1-2.7 3.7-2.7s3 .9 3.7 2.7" />
        </>
    ),
    fees: (
        <>
            <path d="M6 3h12v18l-2-1.3-2 1.3-2-1.3-2 1.3-2-1.3L6 21z" />
            <path d="M10.3 16.4V7.8h2.6a2.3 2.3 0 0 1 0 4.6h-2.6" />
            <path d="M8.6 9.8h6.9M8.6 11.6h6.9" />
        </>
    ),
    discounts: (
        <>
            <path d="M3.8 12.6V4.5a.7.7 0 0 1 .7-.7h8.1l7.6 7.6a1 1 0 0 1 0 1.4l-6.9 6.9a1 1 0 0 1-1.4 0z" />
            <circle cx="8.3" cy="8.3" r="1.4" />
        </>
    ),
    payment: (
        <>
            <rect x="2.8" y="6" width="18.4" height="12" rx="2" />
            <circle cx="12" cy="12" r="2.6" />
            <path d="M6.2 9.3h.01M17.8 14.7h.01" />
        </>
    ),
    admission: (
        <>
            <rect x="5" y="4.6" width="14" height="16.6" rx="2" />
            <path d="M9 3h6v3.2H9z" />
            <path d="M8.3 11.2l1.4 1.4 2.4-2.6M8.3 16.4l1.4 1.4 2.4-2.6M14.4 11.6h1.8M14.4 16.8h1.8" />
        </>
    ),
    sections: (
        <>
            <rect x="3" y="3.8" width="18" height="12.4" rx="1.5" />
            <path d="M8.5 20.5l1.8-4.3M15.5 20.5l-1.8-4.3" />
            <path d="M6.8 8h6.4M6.8 11.2h4M15.6 12.4h2" />
        </>
    ),
};

/** The picture for one step, for its tile in the list and its badge when all is done. */
export function StepIcon({ step }: { step: StepKey }) {
    return (
        <svg
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.8"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            {PATHS[step]}
        </svg>
    );
}

/** The arrow on a button that leads to another screen. */
export function ArrowIcon() {
    return (
        <svg
            className="size-4"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.8"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <path d="M5 12h14M13.5 6.5 19 12l-5.5 5.5" />
        </svg>
    );
}

/** A crossed-out eye, for putting the card away. */
export function HideIcon() {
    return (
        <svg
            className="size-4"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.8"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <path d="M3 3l18 18" />
            <path d="M10.6 6.1c.5-.1.9-.1 1.4-.1 5 0 8.5 4.2 9.5 6-.5.9-1.5 2.3-2.9 3.6M6.3 7.6C4.5 8.9 3.2 10.7 2.5 12c1 1.8 4.5 6 9.5 6 1.6 0 3-.4 4.3-1" />
            <path d="M9.9 10a3 3 0 0 0 4.1 4.1" />
        </svg>
    );
}
