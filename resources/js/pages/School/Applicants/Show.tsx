import { Head, Link } from '@inertiajs/react';
import { Alert, Badge, Breadcrumb, Card, DetailList } from '@/components/ui';
import { SchoolShell } from '../SchoolShell';
import { AnswerGroups } from './AnswerGroups';
import { DecisionCard } from './DecisionCard';
import { StudentCard } from './StudentCard';
import type {
    AnswerGroup,
    ApplicationSummary,
    ApprovedStudent,
    Decision,
    Lookalike,
    StaffNote,
} from './types';

interface ShowProps {
    application: ApplicationSummary;
    groups: AnswerGroup[];
    decision: Decision | null;
    lookalikes: Lookalike[];
    student: ApprovedStudent | null;
    staffNote: StaffNote | null;
    can: { decide: boolean; editNumber: boolean };
    approveUrl: string;
    declineUrl: string;
    sendBackUrl: string;
    waitlistUrl: string;
    listUrl: string;
    logoutUrl: string;
}

/**
 * One application in full: every answer as the parent gave it, and the
 * decision on it. Once approved, the student it made.
 */
export default function Show(props: ShowProps) {
    const { application, decision, student } = props;

    return (
        <SchoolShell logoutUrl={props.logoutUrl}>
            <Head title={application.studentName} />

            <Breadcrumb
                crumbs={[
                    { label: 'Applicants', href: props.listUrl },
                    { label: application.studentName },
                ]}
            />

            <div className="mt-4 flex flex-wrap items-center gap-3">
                <h1 className="text-foreground text-xl font-semibold">{application.studentName}</h1>
                <Badge tone={application.statusTone}>{application.status}</Badge>
            </div>
            <p className="text-muted-foreground mt-1 text-sm tabular-nums">
                {application.reference} &middot; Sent {application.submittedOn}
                {application.resubmittedOn && <> &middot; Changed by the family {application.resubmittedOn}</>}
            </p>

            {props.lookalikes.length > 0 && (
                <div className="mt-6">
                    <Alert tone="warning" title="This may be the same child sent twice">
                        Another application this school year has the same student name and
                        birthdate:{' '}
                        {props.lookalikes.map((other, index) => (
                            <span key={other.reference}>
                                {index > 0 && ', '}
                                <Link href={other.url} className="font-medium underline">
                                    {other.reference}
                                </Link>{' '}
                                ({other.status.toLowerCase()})
                            </span>
                        ))}
                        . Check both before deciding.
                    </Alert>
                </div>
            )}

            <div className="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
                <AnswerGroups groups={props.groups} />

                <div className="space-y-6">
                    <DecisionCard
                        studentName={application.studentName}
                        decision={decision}
                        staffNote={props.staffNote}
                        canDecide={props.can.decide}
                        urls={{
                            approve: props.approveUrl,
                            decline: props.declineUrl,
                            sendBack: props.sendBackUrl,
                            waitlist: props.waitlistUrl,
                        }}
                    />

                    {student && (
                        <StudentCard
                            key={student.number}
                            student={student}
                            canEditNumber={props.can.editNumber}
                        />
                    )}

                    <Card title="Applying for">
                        <DetailList
                            items={[
                                {
                                    key: 'level',
                                    label: 'Grade level',
                                    value: application.gradeLevel,
                                },
                                {
                                    key: 'year',
                                    label: 'School year',
                                    value: application.schoolYear,
                                },
                                { key: 'category', label: 'Category', value: application.category },
                                {
                                    key: 'plan',
                                    label: 'Payment plan',
                                    value: application.plan ?? 'Staff will choose',
                                },
                                ...application.sizes.map((size) => ({
                                    key: `size-${size.item}`,
                                    label: size.item,
                                    value: size.size,
                                })),
                            ]}
                        />
                    </Card>
                </div>
            </div>
        </SchoolShell>
    );
}
