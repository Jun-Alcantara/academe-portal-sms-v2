import type { ReactNode } from 'react';
import { router, usePage } from '@inertiajs/react';
import { FlashToasts } from '@/components/FlashToasts';
import { AppShell, Dropdown, usePrelineInit } from '@/components/ui';

interface AdminShellProps {
    /** Both built from named routes on the server, never written here. */
    dashboardUrl: string;
    logoutUrl: string;
    children: ReactNode;
}

/**
 * The frame every Super Admin screen sits in.
 *
 * Pulled out of the dashboard the moment a second screen needed it, rather
 * than copied: the menu and the account dropdown have to agree across every
 * screen, and two copies of them would not stay in step for long.
 */
export function AdminShell({ dashboardUrl, logoutUrl, children }: AdminShellProps) {
    // Preline draws the account menu, and Preline is not React. Without this
    // the menu is dead on a page it was not initialised for.
    usePrelineInit();

    const user = usePage().props.auth.user;

    return (
        <AppShell
            groups={[
                {
                    label: 'Overview',
                    items: [{ label: 'Schools', href: dashboardUrl, icon: <SchoolIcon /> }],
                },
            ]}
            current={dashboardUrl}
            onSelect={(href) => router.visit(href)}
            account={
                <Dropdown
                    align="end"
                    trigger={
                        <span className="text-foreground hover:bg-muted-hover rounded-lg px-2.5 py-1.5 text-sm">
                            {user?.name ?? 'Account'}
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

function SchoolIcon() {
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
            <path d="m12 3 9 5-9 5-9-5 9-5ZM6 11v5.5c0 1.4 2.7 2.5 6 2.5s6-1.1 6-2.5V11" />
        </svg>
    );
}
