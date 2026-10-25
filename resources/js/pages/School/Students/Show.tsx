import { Head, Link, usePage } from '@inertiajs/react';
import { Alert, Breadcrumb, Tabs } from '@/components/ui';
import type { AnswerGroup } from '../Applicants/types';
import { SchoolShell } from '../SchoolShell';
import { DocumentsTab, type StudentDocument } from './DocumentsTab';
import { FeesTab } from './FeesTab';
import { InformationTab } from './InformationTab';
import type { YearRecord } from './types';

interface ShowProps {
    student: { name: string; number: string; birthdate: string; gender: string };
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
 * One student, in three tabs: their information and where they stand each
 * year, their fees, and the documents sent with their application.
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

            <h1 className="text-foreground mt-4 text-xl font-semibold">{props.student.name}</h1>
            <p className="text-muted-foreground mt-1 text-sm tabular-nums">
                {props.student.number} &middot; {props.student.gender} &middot; Born{' '}
                {props.student.birthdate}
                {props.applicationUrl && (
                    <>
                        {' '}
                        &middot;{' '}
                        <Link href={props.applicationUrl} className="text-primary hover:underline">
                            View application
                        </Link>
                    </>
                )}
            </p>

            {refusals.map((message) => (
                <div key={message} className="mt-6">
                    <Alert tone="error" title="That could not be done">
                        {message}
                    </Alert>
                </div>
            ))}

            <div className="mt-6">
                <Tabs
                    id="student"
                    selected={props.tab}
                    tabs={[
                        {
                            id: 'information',
                            label: 'Information',
                            content: (
                                <InformationTab
                                    details={props.details}
                                    years={props.years}
                                    studentName={props.student.name}
                                />
                            ),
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
            </div>
        </SchoolShell>
    );
}
