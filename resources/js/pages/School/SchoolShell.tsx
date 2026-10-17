import { router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { AppShell, Dropdown, usePrelineInit } from '@/components/ui';

/**
 * The frame every signed-in school screen sits in: the school's name and
 * logo on the left, the account menu on the right.
 *
 * The school comes from the props shared with every page, so no screen has
 * to be told which one it is on. The sign-out address does not — it is built
 * by the server from the school on the request, the same as every other link
 * here, because nothing in this codebase writes an address itself.
 *
 * The menu is empty while there is nothing to put in it. It fills up as the
 * screens its staff use arrive.
 */
export function SchoolShell({ logoutUrl, children }: { logoutUrl: string; children: ReactNode }) {
    usePrelineInit();

    const { auth, school } = usePage().props;

    return (
        <AppShell
            groups={[]}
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
