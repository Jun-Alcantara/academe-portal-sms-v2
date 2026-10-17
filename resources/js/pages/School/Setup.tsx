import { Head, router, usePage } from '@inertiajs/react';
import { AppShell, Badge, Button, Card, Dropdown, usePrelineInit } from '@/components/ui';

interface SetupStep {
    title: string;
    description: string;
}

interface SetupProps {
    schoolName: string;
    logoUrl: string;
    statusLabel: string;
    logoutUrl: string;
    steps: SetupStep[];
}

/**
 * Where a school admin lands while their school is still being set up.
 *
 * It says what is missing and offers nothing to click, because filling any of
 * it in is the next piece of work. Every other screen in the school redirects
 * here until the school is active, so this is the one thing its staff can see.
 */
export default function Setup({
    schoolName,
    logoUrl,
    statusLabel,
    logoutUrl,
    steps,
}: SetupProps) {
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
            <Head title={`Setup — ${schoolName}`} />

            <div className="mx-auto max-w-2xl">
                <div className="flex flex-wrap items-center gap-3">
                    <h1 className="text-foreground text-xl font-semibold">
                        {schoolName} is not ready yet
                    </h1>
                    <Badge tone="warning">{statusLabel}</Badge>
                </div>

                <p className="text-muted-foreground mt-1 text-sm">
                    A few things have to be filled in before the rest of the system has anything to
                    work with. Until then this is the only screen here.
                </p>

                <div className="mt-6 space-y-3">
                    {steps.map((step, index) => (
                        <Card key={step.title}>
                            <div className="flex gap-x-3">
                                <span className="bg-muted text-muted-foreground flex size-7 shrink-0 items-center justify-center rounded-full text-sm font-medium">
                                    {index + 1}
                                </span>
                                <div>
                                    <p className="text-foreground font-medium">{step.title}</p>
                                    <p className="text-muted-foreground mt-0.5 text-sm">
                                        {step.description}
                                    </p>
                                </div>
                            </div>
                        </Card>
                    ))}
                </div>

                <div className="mt-6">
                    <Button disabled>Start setup — coming soon</Button>
                </div>
            </div>
        </AppShell>
    );
}
