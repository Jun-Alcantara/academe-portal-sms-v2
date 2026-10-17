import { router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { AppShell, Dropdown, usePrelineInit, type SideMenuGroup } from '@/components/ui';
import type { SchoolMenu } from '@/types/inertia';

/**
 * The frame every signed-in school screen sits in: the school's name and
 * logo on the left, the account menu on the right, and the side menu once
 * the school is set up.
 *
 * The school comes from the props shared with every page, so no screen has
 * to be told which one it is on. The menu's addresses come from there too —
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
        .find((item) => new URL(item.href).pathname === currentPath)?.href;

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
        </AppShell>
    );
}

function menuGroups(menu: SchoolMenu): SideMenuGroup[] {
    return [
        {
            label: 'Overview',
            items: [{ label: 'Dashboard', href: menu.dashboardUrl, icon: <HomeIcon /> }],
        },
        {
            label: 'School setup',
            items: [{ label: 'Sections', href: menu.sectionsUrl, icon: <SectionsIcon /> }],
        },
    ];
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

function HomeIcon() {
    return <MenuIcon path="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1v-9.5Z" />;
}

function SectionsIcon() {
    return <MenuIcon path="M4 5h16M4 12h16M4 19h16" />;
}
