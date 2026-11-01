/** The side menu's icons: one line drawing each, in the menu's own size and stroke. */
function MenuIcon({ path }: { path: string }) {
    return (
        <svg
            className="size-4"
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

export function ApplicantsIcon() {
    return (
        <MenuIcon path="M9 12h6M9 16h4M8 3h8l4 4v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h3Z" />
    );
}

export function StudentsIcon() {
    return <MenuIcon path="M22 10 12 5 2 10l10 5 10-5ZM6 12v5c3 2 9 2 12 0v-5" />;
}

export function AdmissionIcon() {
    return <MenuIcon path="M12 3v4M12 17v4M3 12h4M17 12h4M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6Z" />;
}

export function HomeIcon() {
    return <MenuIcon path="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1v-9.5Z" />;
}

export function SchoolYearIcon() {
    return <MenuIcon path="M8 3v4M16 3v4M4 11h16M5 5h14a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Z" />;
}

export function GradeLevelsIcon() {
    return <MenuIcon path="M3 20h5v-5h5v-5h5V5h3M3 20h18" />;
}

export function SectionsIcon() {
    return <MenuIcon path="M4 5h16M4 12h16M4 19h16" />;
}

export function TagIcon() {
    return (
        <MenuIcon path="M3 11.5V4a1 1 0 0 1 1-1h7.5a1 1 0 0 1 .7.3l8.5 8.5a1 1 0 0 1 0 1.4l-7.5 7.5a1 1 0 0 1-1.4 0l-8.5-8.5a1 1 0 0 1-.3-.7ZM7.5 7.5h.01" />
    );
}

export function CalendarIcon() {
    return (
        <MenuIcon path="M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z" />
    );
}

export function PriceListIcon() {
    return (
        <MenuIcon path="M5 3h14a1 1 0 0 1 1 1v17l-3-2-3 2-3-2-3 2V4a1 1 0 0 1 1-1ZM9 8h6M9 12h6" />
    );
}

export function StaffIcon() {
    return (
        <MenuIcon path="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
    );
}

export function KeyIcon() {
    return (
        <MenuIcon path="M15.5 7.5 19 4m2-2-9.6 9.6M15.5 7.5l3 3L22 7l-3-3m-7.61 7.61a5.5 5.5 0 1 1-7.78 7.78 5.5 5.5 0 0 1 7.78-7.78Z" />
    );
}

export function PercentIcon() {
    return <MenuIcon path="M19 5 5 19M6.5 9a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5ZM17.5 20a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z" />;
}

export function WalletIcon() {
    return (
        <MenuIcon path="M19 7V5a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2M3 6v13a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-3" />
    );
}

export function CashIcon() {
    return (
        <MenuIcon path="M3 6h18a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1ZM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM6 12h.01M18 12h.01" />
    );
}

export function ReceiptIcon() {
    return (
        <MenuIcon path="M4 2v20l3-2 3 2 3-2 3 2 3-2 1 .7V2l-1 .7-3-2-3 2-3-2-3 2-3-2ZM8 8h8M8 12h8M8 16h5" />
    );
}

export function ShapesIcon() {
    return (
        <MenuIcon path="M4 4h6v6H4ZM14 4h6v6h-6ZM4 14h6v6H4ZM17 14a3 3 0 1 0 0 6 3 3 0 0 0 0-6Z" />
    );
}

/** A bill with a plus: something added to what is owed. */
export function ExtraChargeIcon() {
    return <MenuIcon path="M6 3h12v18l-3-2-3 2-3-2-3 2V3ZM12 8v6M9 11h6" />;
}

/** One person with a plus beside them. */
export function SingleChargeIcon() {
    return <MenuIcon path="M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM2 21v-1a6 6 0 0 1 12 0v1M19 8v6M16 11h6" />;
}

/** A stack of bills: one charge to many students. */
export function BulkChargeIcon() {
    return <MenuIcon path="M4 7h13v13H4zM7 4h13v13M8 12h5M10.5 9.5v5" />;
}
