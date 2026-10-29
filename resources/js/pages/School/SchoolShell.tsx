import { router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { FlashToasts } from '@/components/FlashToasts';
import { AppShell, Dropdown, usePrelineInit, type SideMenuGroup } from '@/components/ui';
import type { SchoolMenuItem } from '@/types/inertia';
import {
    AdmissionIcon,
    ApplicantsIcon,
    CalendarIcon,
    CashIcon,
    GradeLevelsIcon,
    HomeIcon,
    KeyIcon,
    PercentIcon,
    PriceListIcon,
    ReceiptIcon,
    SchoolYearIcon,
    SectionsIcon,
    ShapesIcon,
    StaffIcon,
    StudentsIcon,
    TagIcon,
    WalletIcon,
} from './menuIcons';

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
    'payments.collect': { group: 'Payments', label: 'Collect payment', icon: <CashIcon /> },
    payments: { group: 'Payments', label: 'Payments', icon: <ReceiptIcon /> },
    staff: { group: 'People', label: 'Staff', icon: <StaffIcon /> },
    roles: { group: 'People', label: 'Roles', icon: <KeyIcon /> },
    'settings.payment': { group: 'Settings', label: 'Payment settings', icon: <WalletIcon /> },
    'settings.payment_categories': { group: 'Settings', label: 'Payment categories', icon: <ShapesIcon /> },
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
