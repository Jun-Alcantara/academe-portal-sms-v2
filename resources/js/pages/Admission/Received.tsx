import { Head } from '@inertiajs/react';
import { ButtonLink, Card } from '@/components/ui';
import { SchoolMasthead } from '../School/SchoolMasthead';

interface Props {
    schoolName: string;
    logoUrl: string;
    application: {
        reference: string;
        studentName: string;
        guardianEmail: string;
        schoolYearName: string;
    };
    statusUrl: string;
}

/** What a parent sees once the application is sent: proof, the number to quote, and where to check on it. */
export default function Received({ schoolName, logoUrl, application, statusUrl }: Props) {
    return (
        <div className="bg-background min-h-screen px-4 py-8 sm:px-6">
            <Head title={`Application received · ${schoolName}`} />

            <div className="mx-auto max-w-lg">
                <SchoolMasthead
                    schoolName={schoolName}
                    logoUrl={logoUrl}
                    tagline="Online admission"
                />

                <Card title="We received your application">
                    <div className="space-y-4 text-sm">
                        <p className="text-foreground">
                            {schoolName} has the application for{' '}
                            <strong>{application.studentName}</strong> for school year{' '}
                            {application.schoolYearName}.
                        </p>

                        <div className="bg-muted rounded-xl px-4 py-3 text-center">
                            <p className="text-muted-foreground text-xs">Your reference number</p>
                            <p className="text-foreground mt-1 text-2xl font-semibold tracking-wide tabular-nums">
                                {application.reference}
                            </p>
                        </div>

                        <p className="text-muted-foreground">
                            We also sent this number to {application.guardianEmail}. Keep it, and
                            quote it whenever you contact the school about this application. To see
                            where it stands, use it with that email on the status page.
                        </p>

                        <ButtonLink href={statusUrl} variant="secondary">
                            Check your application
                        </ButtonLink>
                    </div>
                </Card>
            </div>
        </div>
    );
}
