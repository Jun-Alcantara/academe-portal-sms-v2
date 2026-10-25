import { Link } from '@inertiajs/react';
import { StatusDot, type Column, type StatusTone } from '@/components/ui';

export interface ApplicantRow {
    id: number;
    reference: string;
    studentName: string;
    category: string;
    gradeLevel: string;
    schoolYear: string;
    /** Null when the school leaves the plan to staff at enrollment. */
    plan: string | null;
    /** Readable already, e.g. "Oct 23, 2026". */
    submittedOn: string;
    status: string;
    statusTone: StatusTone;
    /** The application in full, with its guardian and documents, where it is approved or declined. */
    url: string;
}

/**
 * The Applicants list's columns: who, for what, how they pay, and where it
 * stands. The name opens the application, as on the Students list; the
 * guardian and the documents are on that page.
 */
export const columns: Column<ApplicantRow>[] = [
    {
        key: 'student',
        header: 'Student',
        cell: (row) => (
            <div className="min-w-0">
                <Link
                    href={row.url}
                    className="text-primary cursor-pointer font-medium hover:underline"
                >
                    {row.studentName}
                </Link>
                <p className="text-muted-foreground text-xs tabular-nums">{row.reference}</p>
            </div>
        ),
    },
    {
        key: 'applying',
        header: 'Applying for',
        cell: (row) => (
            <div>
                <p className="text-foreground text-sm">{row.gradeLevel}</p>
                <p className="text-muted-foreground text-xs">
                    {row.schoolYear} &middot; {row.category}
                </p>
            </div>
        ),
    },
    {
        key: 'plan',
        header: 'Payment plan',
        cell: (row) =>
            row.plan ?? <span className="text-muted-foreground text-sm">Staff will choose</span>,
    },
    {
        key: 'submitted',
        header: 'Sent',
        cell: (row) => <span className="whitespace-nowrap">{row.submittedOn}</span>,
    },
    {
        key: 'status',
        header: 'Status',
        align: 'center',
        cell: (row) => <StatusDot tone={row.statusTone}>{row.status}</StatusDot>,
    },
];
