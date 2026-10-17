import { Head, router, usePage } from '@inertiajs/react';
import { Card, Dropdown, SideMenu, usePrelineInit } from '@/components/ui';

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
 *
 * The shell is kept inside this page on purpose. It moves into the shared set
 * and onto the component showcase when a second screen needs it.
 */
export default function Dashboard({ dashboardUrl, logoutUrl }: DashboardProps) {
    // Preline draws the account menu, and Preline is not React. Without this
    // the menu is dead on a page it was not initialised for.
    usePrelineInit();

    const user = usePage().props.auth.user;

    return (
        <div className="min-h-screen">
            <Head title="Dashboard" />

            <header className="bg-card border-border border-b">
                <div className="mx-auto flex max-w-6xl items-center justify-between gap-4 px-6 py-3">
                    <span className="text-foreground text-sm font-semibold">SMS v2</span>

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
                </div>
            </header>

            <div className="mx-auto flex max-w-6xl flex-col gap-6 px-6 py-6 md:flex-row">
                <aside className="md:w-56 md:shrink-0">
                    {/* One section so far. Schools, staff and the rest join
                        this list with the school-management work. */}
                    <SideMenu
                        groups={[
                            {
                                label: 'Overview',
                                items: [{ label: 'Dashboard', href: dashboardUrl }],
                            },
                        ]}
                        current={dashboardUrl}
                        onSelect={(href) => router.visit(href)}
                    />
                </aside>

                <main className="min-w-0 grow">
                    <h1 className="text-foreground text-xl font-semibold">
                        Welcome{user ? `, ${user.name.split(' ')[0]}` : ''}.
                    </h1>
                    <p className="text-muted-foreground mt-1 text-sm">
                        You are signed in as a Super Admin.
                    </p>

                    <div className="mt-6">
                        <Card title="Nothing here yet">
                            <p className="text-muted-foreground">
                                Managing schools is the next piece of work. When it lands, this is
                                where the schools and their setup will appear.
                            </p>
                        </Card>
                    </div>
                </main>
            </div>
        </div>
    );
}
