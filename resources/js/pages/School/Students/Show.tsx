import { Head, usePage } from '@inertiajs/react';
import { useState } from 'react';
import {
    Alert,
    Breadcrumb,
    Button,
    ButtonLink,
    Card,
    Tabs,
    closeOverlay,
    openOverlay,
} from '@/components/ui';
import type { AnswerGroup } from '../Applicants/types';
import type { PaymentRow, PlanYear } from '../Payments/types';
import { PAYMENT_HISTORY_MODAL, PaymentHistoryModal } from '../Payments/PaymentHistoryModal';
import { VOID_PAYMENT_MODAL, VoidPaymentModal } from '../Payments/VoidPaymentModal';
import { CashIcon, HistoryIcon } from '../Payments/paymentIcons';
import { SchoolShell } from '../SchoolShell';
import { DocumentsTab, type StudentDocument } from './DocumentsTab';
import { FeesTab } from './FeesTab';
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
    /** Each year's plan as the cashier's screen lays it out, paid-up years included. */
    plans: PlanYear[];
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
 * One student. Their name, status and number as the page's title; then the
 * tabs across the full width, each tab bringing its own cards. Their
 * details and history are on the Information tab.
 */
export default function Show(props: ShowProps) {
    const errors = usePage().props.errors as Record<string, string | undefined>;
    const refusals = PAGE_ERRORS.map((key) => errors[key]).filter(Boolean);
    const current = props.years[0] ?? null;
    const [voiding, setVoiding] = useState<PaymentRow | null>(null);

    // The history box closes first, so the void box is never stacked over it.
    const startVoid = (payment: PaymentRow) => {
        closeOverlay(PAYMENT_HISTORY_MODAL);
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
                                    birthdate={props.student.birthdate}
                                    years={props.years}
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
                                    payments={props.payments}
                                    plans={props.plans}
                                />
                            ),
                            actions: (
                                <>
                                    {props.recordPaymentUrl && (
                                        <ButtonLink href={props.recordPaymentUrl} size="sm">
                                            <CashIcon />
                                            Record Payment
                                        </ButtonLink>
                                    )}
                                    {/* Opened from code: this button only appears once Fees is
                                        open, after Preline has wired up the page's triggers. */}
                                    <Button
                                        variant="secondary"
                                        size="sm"
                                        onClick={() => openOverlay(PAYMENT_HISTORY_MODAL)}
                                    >
                                        <HistoryIcon />
                                        Payment History
                                    </Button>
                                </>
                            ),
                        },
                        {
                            id: 'documents',
                            label: 'Documents',
                            content: (
                                <Card>
                                    <DocumentsTab
                                        documents={props.documents}
                                        canOpen={props.can.openDocuments}
                                    />
                                </Card>
                            ),
                        },
                    ]}
                />
            </div>

            <PaymentHistoryModal payments={props.payments} onVoid={startVoid} />
            <VoidPaymentModal payment={voiding} />
        </SchoolShell>
    );
}
