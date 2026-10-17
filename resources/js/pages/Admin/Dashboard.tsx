import { Head, router, usePage } from '@inertiajs/react';
import { AppShell, Card, Dropdown, usePrelineInit } from '@/components/ui';

interface DashboardProps {
    /** Both built from named routes on the server, never written here. */
    dashboardUrl: string;
    logoutUrl: string;
}

/**
 * Where a Super Admin lands after signing in.
 *
 * Deliberately empty: no counts, no school list, no figures, because there is
 * nothing true to show until schools exist. It proves the sign-in holds and
 * gives the later work a shell to grow into.
 */
export default function Dashboard({ dashboardUrl, logoutUrl }: DashboardProps) {
    // Preline draws the account menu, and Preline is not React. Without this
    // the menu is dead on a page it was not initialised for.
    usePrelineInit();

    const user = usePage().props.auth.user;

    return (
        <AppShell
            /* One section so far. Schools, staff and the rest join this list
               with the school-management work. */
            groups={[
                {
                    label: 'Overview',
                    items: [{ label: 'Dashboard', href: dashboardUrl, icon: <HomeIcon /> }],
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
            <Head title="Dashboard" />

            <h1 className="text-foreground text-xl font-semibold">
                Welcome{user ? `, ${user.name.split(' ')[0]}` : ''}.
            </h1>
            <p className="text-muted-foreground mt-1 text-sm">
                You are signed in as a Super Admin.
            </p>

            <div className="mt-6">
                <Card title="Nothing here yet">
                    <p className="text-muted-foreground">
                        Managing schools is the next piece of work. When it lands, this is where the
                        schools and their setup will appear.
                    </p>
                </Card>
            </div>
        </AppShell>
    );
}

function HomeIcon() {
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
            <path d="M3 10.5 12 3l9 7.5M5.5 9.5V20h13V9.5" />
        </svg>
    );
}
