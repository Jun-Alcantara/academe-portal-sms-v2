import { Badge, type Column } from '@/components/ui';

export interface ApplicantRow {
    id: number;
    reference: string;
    studentName: string;
    category: string;
    gradeLevel: string;
    schoolYear: string;
    /** Null when the school leaves the plan to staff at enrollment. */
    plan: string | null;
    guardianName: string;
    guardianEmail: string;
    submittedOn: string;
    status: string;
}

/** The Applicants list's columns: who, for what, how they pay, and who to contact. */
export const columns: Column<ApplicantRow>[] = [
    {
        key: 'student',
        header: 'Student',
        cell: (row) => (
            <div className="min-w-0">
                <p className="text-foreground font-medium">{row.studentName}</p>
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
        key: 'guardian',
        header: 'Guardian',
        cell: (row) => (
            <div className="min-w-0">
                <p className="text-foreground text-sm">{row.guardianName}</p>
                <p className="text-muted-foreground truncate text-xs">{row.guardianEmail}</p>
            </div>
        ),
    },
    { key: 'submitted', header: 'Sent', cell: (row) => row.submittedOn },
    { key: 'status', header: 'Status', cell: (row) => <Badge tone="info">{row.status}</Badge> },
];
