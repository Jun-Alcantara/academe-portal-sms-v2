import { Head } from '@inertiajs/react';
import { SchoolShell } from '../../SchoolShell';
import type { FoundStudent } from '../StudentMatches';
import { StudentSearchBox } from '../StudentSearchBox';

interface IndexProps {
    search: string;
    /** Each one leads to that student's extra charges. */
    students: FoundStudent[];
    logoutUrl: string;
}

/** The way in to charging one student: find them by name or student number. */
export default function Index({ search, students, logoutUrl }: IndexProps) {
    return (
        <SchoolShell logoutUrl={logoutUrl}>
            <Head title="Single student charge" />

            {/* One centred column, the same as Collect payment's. */}
            <div className="mx-auto max-w-2xl">
                <h1 className="text-foreground text-xl font-semibold">Single student charge</h1>
                <p className="text-muted-foreground mt-1 text-sm">
                    Find the student, then add what they are being charged for.
                </p>
            </div>

            <div className="mx-auto mt-6 max-w-2xl">
                <StudentSearchBox searched={search} students={students} />
            </div>
        </SchoolShell>
    );
}
