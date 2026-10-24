import { Head } from '@inertiajs/react';
import { Alert, Card } from '@/components/ui';
import { SchoolMasthead } from './SchoolMasthead';

interface InvitationReadyProps {
    schoolName: string;
    logoUrl: string;
}

/**
 * Where a guardian lands once they have chosen their password. They are
 * not signed in: the parent screens are still to come, and none of the
 * school's are theirs.
 */
export default function InvitationReady({ schoolName, logoUrl }: InvitationReadyProps) {
    return (
        <div className="flex min-h-screen items-center justify-center p-6">
            <Head title={`Your account is ready · ${schoolName}`} />

            <div className="w-full max-w-sm">
                <SchoolMasthead schoolName={schoolName} logoUrl={logoUrl} />

                <Card>
                    <Alert tone="success" title="Your account is ready.">
                        Your password is set. You will use this email and password to sign in and
                        follow your child&rsquo;s school life once the parent pages open. You can
                        close this page.
                    </Alert>
                </Card>
            </div>
        </div>
    );
}
