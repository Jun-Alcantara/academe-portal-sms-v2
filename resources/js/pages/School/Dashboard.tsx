import { Head, router, usePage } from '@inertiajs/react';
import { AppShell, Card, Dropdown, usePrelineInit } from '@/components/ui';

interface DashboardProps {
    schoolName: string;
    logoUrl: string;
    logoutUrl: string;
}

/**
 * A school's landing screen once its setup is finished.
 *
 * Empty, and unreachable until the setup work lands — every school is pending
 * setup for now, so EnsureSchoolSetupIsComplete sends people back before they
 * get here. It exists so the holding screen has somewhere real to redirect
 * from, which is what makes that behaviour testable rather than asserted.
 */
export default function Dashboard({ schoolName, logoUrl, logoutUrl }: DashboardProps) {
    usePrelineInit();

    const user = usePage().props.auth.user;

    return (
        <AppShell
            groups={[]}
            brand={
                <span className="flex items-center gap-x-2">
                    <img src={logoUrl} alt="" className="bg-muted size-6 rounded object-cover" />
                    {schoolName}
                </span>
            }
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
            <Head title={schoolName} />

            <h1 className="text-foreground text-xl font-semibold">
                Welcome{user ? `, ${user.name.split(' ')[0]}` : ''}.
            </h1>

            <div className="mt-6">
                <Card title="Nothing here yet">
                    <p className="text-muted-foreground">
                        This school is set up. The screens its staff actually use arrive with the
                        work that follows.
                    </p>
                </Card>
            </div>
        </AppShell>
    );
}
