/** Icons for the cashier's buttons: one line drawing each, sized to sit beside a button's words. */
function ButtonIcon({ path }: { path: string }) {
    return (
        <svg
            className="size-4 shrink-0"
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <path d={path} />
        </svg>
    );
}

/** A person: the student's own page. */
export function StudentIcon() {
    return <ButtonIcon path="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z" />;
}

/** A banknote: taking a payment. */
export function CashIcon() {
    return (
        <ButtonIcon path="M4 6h16a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2ZM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM6 12h.01M18 12h.01" />
    );
}

/** A clock turning back: what has been paid before. */
export function HistoryIcon() {
    return <ButtonIcon path="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8M3 3v5h5M12 7v5l4 2" />;
}

/** A tick: saving the payment. */
export function SaveIcon() {
    return <ButtonIcon path="M20 6 9 17l-5-5" />;
}
