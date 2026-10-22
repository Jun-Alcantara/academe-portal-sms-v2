import { Head, usePage } from '@inertiajs/react';
import { Alert, Card } from '@/components/ui';
import { SchoolShell } from '../SchoolShell';
import { SettingsCard } from './SettingsCard';
import type { AdmissionSettings, AdmissionYear } from './types';
import { YearAdmission } from './YearAdmission';

interface Props {
    years: AdmissionYear[];
    settings: AdmissionSettings;
    formUrl: string;
    saveUrl: string;
    logoutUrl: string;
}

/**
 * Admission from the school's side: which school years take applications,
 * and how the form behaves.
 *
 * A year opens only once its prices and due dates are complete. The server
 * decides that; this screen shows the same list it decides from.
 */
export default function Index({ years, settings, formUrl, saveUrl, logoutUrl }: Props) {
    const refusal = usePage().props.errors.admission;

    return (
        <SchoolShell logoutUrl={logoutUrl}>
            <Head title="Admission" />

            <div className="mx-auto max-w-3xl space-y-6">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="text-foreground text-xl font-semibold">Admission</h1>
                        <p className="text-muted-foreground mt-1 text-sm">
                            Which school years take applications online, and how your form behaves.
                        </p>
                    </div>

                    <a
                        href={formUrl}
                        className="text-primary text-sm font-medium hover:underline"
                        target="_blank"
                        rel="noreferrer"
                    >
                        Open the form parents see
                    </a>
                </div>

                {refusal && <Alert tone="error" title={refusal} />}

                <Card
                    title="School years"
                    description="Every school year starts closed. Closing a school year closes its admission too."
                >
                    {years.length === 0 ? (
                        <p className="text-muted-foreground text-sm">
                            There is no school year that is not closed.
                        </p>
                    ) : (
                        <div className="divide-card-divider divide-y">
                            {years.map((year) => (
                                <YearAdmission key={year.id} year={year} />
                            ))}
                        </div>
                    )}
                </Card>

                <SettingsCard settings={settings} saveUrl={saveUrl} />
            </div>
        </SchoolShell>
    );
}
