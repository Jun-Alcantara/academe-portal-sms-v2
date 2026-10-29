import { Head } from '@inertiajs/react';
import { Alert } from '@/components/ui';
import { SchoolMasthead } from '../School/SchoolMasthead';
import { StatusLookup } from './StatusLookup';
import { StatusResult, type ApplicationStatus } from './StatusResult';

interface Props {
    schoolName: string;
    logoUrl: string;
    /** The application found, read fresh on every visit; null until one is found. */
    application: ApplicationStatus | null;
    /** True straight after the family sent their changes. */
    justUpdated: boolean;
    /** A made-up reference in this school's format, for the placeholder. */
    referenceExample: string;
    checkUrl: string;
    forgetUrl: string;
    formUrl: string;
}

/** Where a parent checks an application, with no sign-in. */
export default function Status({
    schoolName,
    logoUrl,
    application,
    justUpdated,
    referenceExample,
    checkUrl,
    forgetUrl,
    formUrl,
}: Props) {
    return (
        <div className="bg-background min-h-screen px-4 py-8 sm:px-6">
            <Head title={`Application status · ${schoolName}`} />

            <div className="mx-auto max-w-lg">
                <SchoolMasthead schoolName={schoolName} logoUrl={logoUrl} tagline="Application status" />

                {justUpdated && (
                    <div className="mb-5">
                        <Alert tone="success" title="Your changes were sent">
                            The school will review the application again.
                        </Alert>
                    </div>
                )}

                {application ? (
                    <StatusResult application={application} forgetUrl={forgetUrl} />
                ) : (
                    <StatusLookup checkUrl={checkUrl} referenceExample={referenceExample} />
                )}

                <p className="text-muted-foreground mt-6 text-center text-sm">
                    Have not applied yet?{' '}
                    <a href={formUrl} className="text-primary font-medium hover:underline">
                        Go to the admission form
                    </a>
                </p>
            </div>
        </div>
    );
}
