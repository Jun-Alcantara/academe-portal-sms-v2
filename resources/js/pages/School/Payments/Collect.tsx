import { Head } from '@inertiajs/react';
import { SchoolShell } from '../SchoolShell';
import { RecentPayments, type RecentPayment } from './RecentPayments';
import type { FoundStudent } from './StudentMatches';
import { StudentSearchBox } from './StudentSearchBox';

interface CollectProps {
    search: string;
    students: FoundStudent[];
    /** The latest payments the person at the counter recorded, newest first. */
    recentPayments: RecentPayment[];
    logoutUrl: string;
}

/**
 * The cashier's way in: find the student whose family is at the counter.
 * Under the search, the payments they recorded last.
 */
export default function Collect({ search, students, recentPayments, logoutUrl }: CollectProps) {
    return (
        <SchoolShell logoutUrl={logoutUrl}>
            <Head title="Collect payment" />

            {/* One centred column; the words in it still start on the left. */}
            <div className="mx-auto max-w-2xl">
                <h1 className="text-foreground text-xl font-semibold">Collect payment</h1>
                <p className="text-muted-foreground mt-1 text-sm">
                    Find the student by name or student number, then write down what the family paid.
                </p>
            </div>

            <div className="mx-auto mt-6 max-w-2xl">
                <StudentSearchBox searched={search} students={students} />
            </div>

            <div className="mx-auto mt-8 max-w-2xl">
                <RecentPayments payments={recentPayments} />
            </div>
        </SchoolShell>
    );
}
