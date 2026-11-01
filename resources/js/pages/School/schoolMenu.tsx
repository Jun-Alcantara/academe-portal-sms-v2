import type { ReactNode } from 'react';
import { isSideMenuFolder, type SideMenuFolder, type SideMenuGroup } from '@/components/ui';
import type { SchoolMenuItem } from '@/types/inertia';
import {
    AdmissionIcon,
    ApplicantsIcon,
    BulkChargeIcon,
    CalendarIcon,
    CashIcon,
    ExtraChargeIcon,
    GradeLevelsIcon,
    HomeIcon,
    KeyIcon,
    PercentIcon,
    PriceListIcon,
    ReceiptIcon,
    SchoolYearIcon,
    SectionsIcon,
    ShapesIcon,
    SingleChargeIcon,
    StaffIcon,
    StudentsIcon,
    TagIcon,
    WalletIcon,
} from './menuIcons';

/**
 * How each menu entry the server sends is labelled, which group it sits in,
 * and the folder inside that group, if any, that it opens from.
 */
const MENU: Record<
    SchoolMenuItem['key'],
    { group: string; label: string; icon: ReactNode; folder?: string }
> = {
    dashboard: { group: 'Overview', label: 'Dashboard', icon: <HomeIcon /> },
    school_years: { group: 'School setup', label: 'School years', icon: <SchoolYearIcon /> },
    grade_levels: { group: 'School setup', label: 'Grade levels', icon: <GradeLevelsIcon /> },
    sections: { group: 'School setup', label: 'Sections', icon: <SectionsIcon /> },
    'fees.items': { group: 'Fees', label: 'Fee items', icon: <TagIcon /> },
    'fees.plans': { group: 'Fees', label: 'Payment plans', icon: <CalendarIcon /> },
    'fees.schedule': { group: 'Fees', label: 'Schedule of fees', icon: <PriceListIcon /> },
    'fees.discounts': { group: 'Fees', label: 'Discounts', icon: <PercentIcon /> },
    applicants: { group: 'Admission', label: 'Applicants', icon: <ApplicantsIcon /> },
    'admission.settings': {
        group: 'Admission',
        label: 'Admission settings',
        icon: <AdmissionIcon />,
    },
    students: { group: 'Enrollment', label: 'Students', icon: <StudentsIcon /> },
    'payments.collect': { group: 'Payments', label: 'Collect payment', icon: <CashIcon /> },
    'payments.charges': {
        group: 'Payments',
        folder: 'Extra charges',
        label: 'Single student charge',
        icon: <SingleChargeIcon />,
    },
    'payments.bulk_charges': {
        group: 'Payments',
        folder: 'Extra charges',
        label: 'Bulk charges',
        icon: <BulkChargeIcon />,
    },
    payments: { group: 'Payments', label: 'Payments', icon: <ReceiptIcon /> },
    staff: { group: 'People', label: 'Staff', icon: <StaffIcon /> },
    roles: { group: 'People', label: 'Roles', icon: <KeyIcon /> },
    'settings.payment': { group: 'Settings', label: 'Payment settings', icon: <WalletIcon /> },
    'settings.payment_categories': {
        group: 'Settings',
        label: 'Payment categories',
        icon: <ShapesIcon />,
    },
};

/** The icon each folder shows beside its name. */
const FOLDER_ICONS: Record<string, ReactNode> = {
    'Extra charges': <ExtraChargeIcon />,
};

/** The server's menu entries, sorted into their groups and folders in the order sent. */
export function menuGroups(menu: SchoolMenuItem[]): SideMenuGroup[] {
    const groups: SideMenuGroup[] = [];

    for (const item of menu) {
        const { group, label, icon, folder } = MENU[item.key];
        let target = groups.find((candidate) => candidate.label === group);
        const entry = { label, href: item.href, icon };

        if (!target) {
            target = { label: group, items: [] };
            groups.push(target);
        }

        if (folder) {
            folderIn(target, folder).items.push(entry);
        } else {
            target.items.push(entry);
        }
    }

    return groups;
}

/** The named folder in a group, made the first time a page needs it. */
function folderIn(group: SideMenuGroup, label: string): SideMenuFolder {
    const existing = group.items.find(
        (entry): entry is SideMenuFolder => isSideMenuFolder(entry) && entry.label === label,
    );

    if (existing) {
        return existing;
    }

    const folder: SideMenuFolder = { label, icon: FOLDER_ICONS[label], items: [] };
    group.items.push(folder);

    return folder;
}
