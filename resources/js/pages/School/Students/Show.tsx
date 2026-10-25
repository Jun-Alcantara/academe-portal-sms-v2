import { Head, usePage } from '@inertiajs/react';
import { Alert, Breadcrumb, Tabs } from '@/components/ui';
import type { AnswerGroup } from '../Applicants/types';
import { SchoolShell } from '../SchoolShell';
import { DocumentsTab, type StudentDocument } from './DocumentsTab';
import { FeesTab } from './FeesTab';
import { HistoryCard } from './HistoryCard';
import { InformationTab } from './InformationTab';
import { StudentHeader, type StudentSummary } from './StudentHeader';
import type { YearRecord } from './types';

interface ShowProps {
    student: StudentSummary;
    /** Which tab opens: information, fees or documents. Taken from the address. */
    tab: string;
    /** The application the student came from, for staff who can read it. */
    applicationUrl: string | null;
    /** The application's answers, files left out. */
    details: AnswerGroup[];
    documents: StudentDocument[];
    /** Newest school year first. */
    years: YearRecord[];
    can: { giveDiscounts: boolean; openDocuments: boolean };
    listUrl: string;
    logoutUrl: string;
}

/** Refusals that belong to the student rather than to one box on a form. */
const PAGE_ERRORS = ['enrollment', 'fees', 'discount_type_id'] as const;

/**
 * One student, in three parts: who they are and where they stand across
 * the top; their information, fees and documents in tabs; and the history
 * of their status beside the tabs.
 */
export default function Show(props: ShowProps) {
    const errors = usePage().props.errors as Record<string, string | undefined>;
    const refusals = PAGE_ERRORS.map((key) => errors[key]).filter(Boolean);

    return (
        <SchoolShell logoutUrl={props.logoutUrl}>
            <Head title={props.student.name} />

            <Breadcrumb
                crumbs={[{ label: 'Students', href: props.listUrl }, { label: props.student.name }]}
            />

            <div className="mt-4">
                <StudentHeader
                    student={props.student}
                    current={props.years[0] ?? null}
                    applicationUrl={props.applicationUrl}
                />
            </div>

            {refusals.map((message) => (
                <div key={message} className="mt-6">
                    <Alert tone="error" title="That could not be done">
                        {message}
                    </Alert>
                </div>
            ))}

            <div className="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
                <Tabs
                    id="student"
                    selected={props.tab}
                    tabs={[
                        {
                            id: 'information',
                            label: 'Information',
                            content: <InformationTab details={props.details} />,
                        },
                        {
                            id: 'fees',
                            label: 'Fees',
                            content: (
                                <FeesTab
                                    years={props.years}
                                    canGiveDiscounts={props.can.giveDiscounts}
                                />
                            ),
                        },
                        {
                            id: 'documents',
                            label: 'Documents',
                            content: (
                                <DocumentsTab
                                    documents={props.documents}
                                    canOpen={props.can.openDocuments}
                                />
                            ),
                        },
                    ]}
                />

                <div>
                    <HistoryCard years={props.years} />
                </div>
            </div>
        </SchoolShell>
    );
}
