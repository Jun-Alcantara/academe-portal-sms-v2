import { Head, Link } from '@inertiajs/react';
import { Alert, Badge, Breadcrumb } from '@/components/ui';
import { SchoolShell } from '../SchoolShell';
import { AnswerGroups } from './AnswerGroups';
import { DecisionCard } from './DecisionCard';
import { HistoryCard } from './HistoryCard';
import { StudentCard } from './StudentCard';
import type {
    AnswerGroup,
    ApplicantAction,
    ApplicationSummary,
    ApprovedStudent,
    Decision,
    HistoryEntry,
    Lookalike,
    NextStep,
} from './types';

/** The "Applying for" group, which leads the answers with the Student card under it. */
const APPLYING_FOR = 'system';

interface ShowProps {
    application: ApplicationSummary;
    groups: AnswerGroup[];
    decision: Decision | null;
    nextStep: NextStep | null;
    actions: ApplicantAction[];
    history: HistoryEntry[];
    lookalikes: Lookalike[];
    student: ApprovedStudent | null;
    can: { decide: boolean; editNumber: boolean };
    approveUrl: string;
    declineUrl: string;
    sendBackUrl: string;
    waitlistUrl: string;
    listUrl: string;
    logoutUrl: string;
}

/**
 * One application in full. On the left, what the family applied for, the
 * student it made once approved, then every other answer. On the right,
 * what happens next and the back and forth so far.
 */
export default function Show(props: ShowProps) {
    const { application, student } = props;
    const applyingFor = props.groups.filter((group) => group.key === APPLYING_FOR);
    const otherAnswers = props.groups.filter((group) => group.key !== APPLYING_FOR);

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

            {props.lookalikes.length > 0 && <Lookalikes lookalikes={props.lookalikes} />}

            <div className="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
                <div className="space-y-6">
                    <AnswerGroups groups={applyingFor} />

                    {student && (
                        <StudentCard
                            key={student.number}
                            student={student}
                            canEditNumber={props.can.editNumber}
                        />
                    )}

                    <AnswerGroups groups={otherAnswers} />
                </div>

                <div className="space-y-6 lg:order-none order-first">
                    <DecisionCard
                        studentName={application.studentName}
                        decision={props.decision}
                        nextStep={props.nextStep}
                        actions={props.can.decide ? props.actions : []}
                        urls={{
                            approve: props.approveUrl,
                            decline: props.declineUrl,
                            sendBack: props.sendBackUrl,
                            waitlist: props.waitlistUrl,
                        }}
                    />

                    <HistoryCard history={props.history} />
                </div>
            </div>
        </SchoolShell>
    );
}

function Lookalikes({ lookalikes }: { lookalikes: Lookalike[] }) {
    return (
        <div className="mt-6">
            <Alert tone="warning" title="This may be the same child sent twice">
                Another application this school year has the same student name and birthdate:{' '}
                {lookalikes.map((other, index) => (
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
    );
}
