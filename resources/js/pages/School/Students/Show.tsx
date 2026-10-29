import { Head, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { Alert, Breadcrumb, Card, Tabs, openOverlay } from '@/components/ui';
import type { AnswerGroup } from '../Applicants/types';
import type { PaymentRow } from '../Payments/types';
import { VOID_PAYMENT_MODAL, VoidPaymentModal } from '../Payments/VoidPaymentModal';
import { SchoolShell } from '../SchoolShell';
import { DetailsCard } from './DetailsCard';
import { DocumentsTab, type StudentDocument } from './DocumentsTab';
import { FeesTab } from './FeesTab';
import { HistoryCard } from './HistoryCard';
import { InformationTab } from './InformationTab';
import { StudentTitle } from './StudentTitle';
import type { YearRecord } from './types';

interface ShowProps {
    student: { name: string; number: string; birthdate: string; gender: string };
    /** Which tab opens: information, fees or documents. Taken from the address. */
    tab: string;
    /** The application's answers, files left out. */
    details: AnswerGroup[];
    documents: StudentDocument[];
    /** Newest school year first. */
    years: YearRecord[];
    /** Every payment recorded for the student, newest first, voided ones included. */
    payments: PaymentRow[];
    /** The cashier's screen for this student, for someone who can record payments. */
    recordPaymentUrl: string | null;
    can: { giveDiscounts: boolean; openDocuments: boolean };
    listUrl: string;
    logoutUrl: string;
}

/** Refusals that belong to the student rather than to one box on a form. */
const PAGE_ERRORS = ['enrollment', 'fees', 'discount_type_id'] as const;

/**
 * One student. Their name, status and number as the page's title; then two
 * columns that start on the same line: the tabs in one card on the left,
 * and on the right their details with the history under it, always in view.
 *
 * On a phone it reads title, details, tabs, history.
 */
export default function Show(props: ShowProps) {
    const errors = usePage().props.errors as Record<string, string | undefined>;
    const refusals = PAGE_ERRORS.map((key) => errors[key]).filter(Boolean);
    const current = props.years[0] ?? null;
    const [voiding, setVoiding] = useState<PaymentRow | null>(null);

    const startVoid = (payment: PaymentRow) => {
        setVoiding(payment);
        openOverlay(VOID_PAYMENT_MODAL);
    };

    return (
        <SchoolShell logoutUrl={props.logoutUrl}>
            <Head title={props.student.name} />

            <Breadcrumb
                crumbs={[{ label: 'Students', href: props.listUrl }, { label: props.student.name }]}
            />

            <div className="mt-4">
                <StudentTitle
                    name={props.student.name}
                    number={props.student.number}
                    gender={props.student.gender}
                    current={current}
                />
            </div>

            {refusals.map((message) => (
                <div key={message} className="mt-6">
                    <Alert tone="error" title="That could not be done">
                        {message}
                    </Alert>
                </div>
            ))}

            {/* Placed by row and column on a wide screen, so the details and the
                tabs start on one line and the history follows the details. */}
            <div className="mt-6 grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] lg:grid-rows-[auto_1fr]">
                <div className="lg:col-start-2 lg:row-start-1">
                    <DetailsCard birthdate={props.student.birthdate} current={current} />
                </div>

                <div className="lg:col-start-1 lg:row-span-2 lg:row-start-1">
                    <Card>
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
                                            payments={props.payments}
                                            recordPaymentUrl={props.recordPaymentUrl}
                                            onVoid={startVoid}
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
                    </Card>
                </div>

                <div className="lg:col-start-2 lg:row-start-2">
                    <HistoryCard years={props.years} />
                </div>
            </div>

            <VoidPaymentModal payment={voiding} />
        </SchoolShell>
    );
}
