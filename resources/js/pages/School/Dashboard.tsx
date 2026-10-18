import { Head, usePage } from '@inertiajs/react';
import { Alert, Card } from '@/components/ui';
import { SchoolShell } from './SchoolShell';

interface DashboardProps {
    schoolName: string;
    logoUrl: string;
    logoutUrl: string;
}

/**
 * A school's landing screen once its setup is finished.
 *
 * Still mostly empty: the screens its staff actually use arrive with the work
 * that follows, and the list of what is left to set up is its own ticket.
 */
export default function Dashboard({ schoolName, logoutUrl }: DashboardProps) {
    const user = usePage().props.auth.user;
    const { status, warning } = usePage().props.flash;

    return (
        <SchoolShell logoutUrl={logoutUrl}>
            <Head title={schoolName} />

            <h1 className="text-foreground text-xl font-semibold">
                Welcome{user ? `, ${user.name.split(' ')[0]}` : ''}.
            </h1>

            {status && (
                <div className="mt-4">
                    <Alert tone="success" title={status} />
                </div>
            )}

            {warning && (
                <div className="mt-4">
                    <Alert tone="warning" title={warning} />
                </div>
            )}

            <div className="mt-6">
                <Card title="Nothing here yet">
                    <p className="text-muted-foreground">
                        This school is set up. The screens its staff actually use arrive with the
                        work that follows.
                    </p>
                </Card>
            </div>
        </SchoolShell>
    );
}
