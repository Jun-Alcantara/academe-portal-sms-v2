import { router, usePage } from '@inertiajs/react';
import { Alert, Badge, Button, Card, Modal } from '@/components/ui';
import { DECLINE_MODAL, DeclineModal } from './DeclineModal';
import { NoteModal } from './NoteModal';
import { NextStepLine } from './NextStepLine';
import type { ApplicantAction, Decision, NextStep } from './types';

const APPROVE_MODAL = 'approve-application';
const SEND_BACK_MODAL = 'send-back-application';
const WAITLIST_MODAL = 'waitlist-application';

interface DecisionCardProps {
    studentName: string;
    decision: Decision | null;
    nextStep: NextStep | null;
    actions: ApplicantAction[];
    urls: { approve: string; decline: string; sendBack: string; waitlist: string };
}

/**
 * What happens next with the application, and the buttons to do it. Once
 * decided, who decided, when and why.
 *
 * Says first whose move it is. While it waits on staff, Approve is the one
 * button that stands out; while it waits on the family, none does. Only the
 * actions that make sense from where it stands are offered.
 */
export function DecisionCard({ studentName, decision, nextStep, actions, urls }: DecisionCardProps) {
    const refusal = usePage().props.errors.decision;
    const can = (action: ApplicantAction) => actions.includes(action);

    if (decision !== null) {
        return <Decided decision={decision} />;
    }

    return (
        <Card title="Decision">
            {refusal && (
                <div className="mb-4">
                    <Alert tone="error" title="Not saved">
                        {refusal}
                    </Alert>
                </div>
            )}

            {nextStep && <NextStepLine step={nextStep} />}

            <div className="flex flex-wrap gap-2">
                {can('approve') && (
                    <Button
                        variant={nextStep?.waitingOn === 'family' ? 'secondary' : 'primary'}
                        data-hs-overlay={`#${APPROVE_MODAL}`}
                    >
                        Approve
                    </Button>
                )}
                {can('send_back') && (
                    <Button variant="secondary" data-hs-overlay={`#${SEND_BACK_MODAL}`}>
                        Send back for changes
                    </Button>
                )}
                {can('waitlist') && (
                    <Button variant="secondary" data-hs-overlay={`#${WAITLIST_MODAL}`}>
                        Waiting list
                    </Button>
                )}
                {can('decline') && (
                    <Button variant="ghost-destructive" data-hs-overlay={`#${DECLINE_MODAL}`}>
                        Decline
                    </Button>
                )}
            </div>

            <Modal
                id={APPROVE_MODAL}
                title={`Approve ${studentName}?`}
                description="They become a student of your school and get a student number. The guardian is emailed, and invited to set up their account if they do not have one. This cannot be undone here."
                footer={
                    <>
                        <Button variant="secondary" data-hs-overlay={`#${APPROVE_MODAL}`}>
                            Cancel
                        </Button>
                        <Button
                            data-hs-overlay={`#${APPROVE_MODAL}`}
                            onClick={() => router.post(urls.approve, {}, { preserveScroll: true })}
                        >
                            Approve
                        </Button>
                    </>
                }
            />

            <NoteModal
                id={SEND_BACK_MODAL}
                title={`Send ${studentName}'s application back?`}
                description="The guardian is emailed your note and can change the application from the status page. It comes back to you once they send their changes."
                required
                submitLabel="Send back"
                submitUrl={urls.sendBack}
            />

            <NoteModal
                id={WAITLIST_MODAL}
                title={`Put ${studentName} on the waiting list?`}
                description="For a grade level that is full for now. The guardian is emailed, and you can approve from the waiting list when a place opens."
                required={false}
                submitLabel="Put on waiting list"
                submitUrl={urls.waitlist}
            />

            <DeclineModal studentName={studentName} submitUrl={urls.decline} />
        </Card>
    );
}

function Decided({ decision }: { decision: Decision }) {
    const approved = decision.status === 'approved';

    return (
        <Card
            title="Decision"
            actions={
                <Badge tone={approved ? 'success' : 'neutral'}>
                    {approved ? 'Approved' : 'Declined'}
                </Badge>
            }
        >
            <p className="text-muted-foreground">
                {approved ? 'Approved' : 'Declined'} by{' '}
                <span className="text-foreground font-medium">{decision.by}</span> on {decision.on}.
            </p>

            {decision.reason && (
                <div className="mt-3">
                    <p className="text-muted-foreground text-xs font-medium tracking-wide uppercase">
                        Reason sent to the family
                    </p>
                    <p className="text-foreground mt-1 whitespace-pre-line">{decision.reason}</p>
                </div>
            )}
        </Card>
    );
}
