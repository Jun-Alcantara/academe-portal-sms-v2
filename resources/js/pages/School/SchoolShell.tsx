import { router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { FlashToasts } from '@/components/FlashToasts';
import { AppShell, Dropdown, usePrelineInit, type SideMenuGroup } from '@/components/ui';
import type { SchoolMenuItem } from '@/types/inertia';

/**
 * The frame every signed-in school screen sits in: the school's name and
 * logo on the left, the account menu on the right, and the side menu once
 * the school is set up.
 *
 * The school comes from the props shared with every page, so no screen has
 * to be told which one it is on. The menu's addresses come from there too,
 * built by the server, the same as every other link here, because nothing in
 * this codebase writes an address itself. While setup is unfinished the
 * server sends no menu, and AppShell draws no sidebar at all.
 */
export function SchoolShell({ logoutUrl, children }: { logoutUrl: string; children: ReactNode }) {
    usePrelineInit();

    const { auth, school } = usePage().props;
    const currentPath = usePage().url.split('?')[0];
    const groups = school?.menu ? menuGroups(school.menu) : [];
    const current = groups
        .flatMap((group) => group.items)
        .find((item) => isUnder(currentPath, new URL(item.href).pathname))?.href;

    return (
        <AppShell
            groups={groups}
            current={current}
            onSelect={(href) => router.visit(href)}
            brand={
                <span className="flex items-center gap-x-2">
                    {school && (
                        <img
                            src={school.logoUrl}
                            alt=""
                            className="bg-muted size-6 rounded object-cover"
                        />
                    )}
                    {school?.name}
                </span>
            }
            account={
                <Dropdown
                    align="end"
                    trigger={
                        <span className="text-foreground hover:bg-muted-hover rounded-lg px-2.5 py-1.5 text-sm">
                            {auth.user?.name ?? 'Account'}
                        </span>
                    }
                    items={[
                        {
                            label: 'Sign out',
                            destructive: true,
                            onSelect: () => router.post(logoutUrl),
                        },
                    ]}
                />
            }
        >
            {children}
            <FlashToasts />
        </AppShell>
    );
}

/**
 * Whether a page belongs to a menu entry: the entry's own page, or anything
 * beneath it, so one staff member's page still lights up Staff. The dashboard
 * sits at the root, so it only ever matches itself.
 */
function isUnder(path: string, entry: string): boolean {
    return entry === '/' ? path === '/' : path === entry || path.startsWith(`${entry}/`);
}

/** How each menu entry the server sends is labelled, and which group it sits in. */
const MENU: Record<SchoolMenuItem['key'], { group: string; label: string; icon: ReactNode }> = {
    dashboard: { group: 'Overview', label: 'Dashboard', icon: <HomeIcon /> },
    school_years: { group: 'School setup', label: 'School years', icon: <SchoolYearIcon /> },
    grade_levels: { group: 'School setup', label: 'Grade levels', icon: <GradeLevelsIcon /> },
    sections: { group: 'School setup', label: 'Sections', icon: <SectionsIcon /> },
    'fees.items': { group: 'Fees', label: 'Fee items', icon: <TagIcon /> },
    'fees.plans': { group: 'Fees', label: 'Payment plans', icon: <CalendarIcon /> },
    'fees.schedule': { group: 'Fees', label: 'Schedule of fees', icon: <PriceListIcon /> },
    'fees.discounts': { group: 'Fees', label: 'Discounts', icon: <PercentIcon /> },
    applicants: { group: 'Admission', label: 'Applicants', icon: <ApplicantsIcon /> },
    'admission.settings': { group: 'Admission', label: 'Admission settings', icon: <AdmissionIcon /> },
    students: { group: 'Enrollment', label: 'Students', icon: <StudentsIcon /> },
    staff: { group: 'People', label: 'Staff', icon: <StaffIcon /> },
    roles: { group: 'People', label: 'Roles', icon: <KeyIcon /> },
    'settings.payment': { group: 'Settings', label: 'Payment settings', icon: <WalletIcon /> },
};

function menuGroups(menu: SchoolMenuItem[]): SideMenuGroup[] {
    const groups: SideMenuGroup[] = [];

    for (const item of menu) {
        const { group, label, icon } = MENU[item.key];
        const existing = groups.find((candidate) => candidate.label === group);
        const entry = { label, href: item.href, icon };

        if (existing) {
            existing.items.push(entry);
        } else {
            groups.push({ label: group, items: [entry] });
        }
    }

    return groups;
}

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

function ApplicantsIcon() {
    return (
        <MenuIcon path="M9 12h6M9 16h4M8 3h8l4 4v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h3Z" />
    );
}

function StudentsIcon() {
    return <MenuIcon path="M22 10 12 5 2 10l10 5 10-5ZM6 12v5c3 2 9 2 12 0v-5" />;
}

function AdmissionIcon() {
    return <MenuIcon path="M12 3v4M12 17v4M3 12h4M17 12h4M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6Z" />;
}

function HomeIcon() {
    return <MenuIcon path="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1v-9.5Z" />;
}

function SchoolYearIcon() {
    return <MenuIcon path="M8 3v4M16 3v4M4 11h16M5 5h14a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Z" />;
}

function GradeLevelsIcon() {
    return <MenuIcon path="M3 20h5v-5h5v-5h5V5h3M3 20h18" />;
}

function SectionsIcon() {
    return <MenuIcon path="M4 5h16M4 12h16M4 19h16" />;
}

function TagIcon() {
    return (
        <MenuIcon path="M3 11.5V4a1 1 0 0 1 1-1h7.5a1 1 0 0 1 .7.3l8.5 8.5a1 1 0 0 1 0 1.4l-7.5 7.5a1 1 0 0 1-1.4 0l-8.5-8.5a1 1 0 0 1-.3-.7ZM7.5 7.5h.01" />
    );
}

function CalendarIcon() {
    return (
        <MenuIcon path="M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z" />
    );
}

function PriceListIcon() {
    return (
        <MenuIcon path="M5 3h14a1 1 0 0 1 1 1v17l-3-2-3 2-3-2-3 2V4a1 1 0 0 1 1-1ZM9 8h6M9 12h6" />
    );
}

function StaffIcon() {
    return (
        <MenuIcon path="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
    );
}

function KeyIcon() {
    return (
        <MenuIcon path="M15.5 7.5 19 4m2-2-9.6 9.6M15.5 7.5l3 3L22 7l-3-3m-7.61 7.61a5.5 5.5 0 1 1-7.78 7.78 5.5 5.5 0 0 1 7.78-7.78Z" />
    );
}

function PercentIcon() {
    return <MenuIcon path="M19 5 5 19M6.5 9a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5ZM17.5 20a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z" />;
}

function WalletIcon() {
    return (
        <MenuIcon path="M19 7V5a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2M3 6v13a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-3" />
    );
}
