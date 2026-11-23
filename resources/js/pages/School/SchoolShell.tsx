import { router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { FlashToasts } from '@/components/FlashToasts';
import { AppShell, Dropdown, sideMenuPages, usePrelineInit } from '@/components/ui';
import { ImpersonationBanner } from './ImpersonationBanner';
import { menuGroups } from './schoolMenu';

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
        .flatMap(sideMenuPages)
        .find((item) => isUnder(currentPath, new URL(item.href).pathname))?.href;

    return (
        <AppShell
            groups={groups}
            current={current}
            onSelect={(href) => router.visit(href)}
            notice={<ImpersonationBanner />}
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
