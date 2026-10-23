import { Link } from '@inertiajs/react';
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
    statusTone: 'info' | 'success' | 'neutral';
    /** The application in full, where it is approved or declined. */
    url: string;
    /** Each opens through a link made fresh on the click, which works for five minutes. */
    documents: { id: number; label: string; name: string; url: string }[];
}

/** The Applicants list's columns: who, for what, how they pay, and who to contact. */
export const columns: Column<ApplicantRow>[] = [
    {
        key: 'student',
        header: 'Student',
        cell: (row) => (
            <div className="min-w-0">
                <Link href={row.url} className="text-foreground font-medium hover:underline">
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
        key: 'guardian',
        header: 'Guardian',
        cell: (row) => (
            <div className="min-w-0">
                <p className="text-foreground text-sm">{row.guardianName}</p>
                <p className="text-muted-foreground truncate text-xs">{row.guardianEmail}</p>
            </div>
        ),
    },
    {
        key: 'documents',
        header: 'Documents',
        cell: (row) =>
            row.documents.length === 0 ? (
                <span className="text-muted-foreground text-sm">None</span>
            ) : (
                <ul className="space-y-0.5">
                    {row.documents.map((document) => (
                        <li key={document.id}>
                            {/* A new tab, so the list stays where it was. */}
                            <a
                                href={document.url}
                                target="_blank"
                                rel="noopener"
                                title={document.name}
                                className="text-primary text-sm hover:underline"
                            >
                                {document.label}
                            </a>
                        </li>
                    ))}
                </ul>
            ),
    },
    { key: 'submitted', header: 'Sent', cell: (row) => row.submittedOn },
    {
        key: 'status',
        header: 'Status',
        cell: (row) => <Badge tone={row.statusTone}>{row.status}</Badge>,
    },
];
