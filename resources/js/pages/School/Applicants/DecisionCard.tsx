import { router, usePage } from '@inertiajs/react';
import { Alert, Badge, Button, Card, Modal } from '@/components/ui';
import { DECLINE_MODAL, DeclineModal } from './DeclineModal';
import type { Decision } from './types';

const APPROVE_MODAL = 'approve-application';

interface DecisionCardProps {
    studentName: string;
    decision: Decision | null;
    canDecide: boolean;
    approveUrl: string;
    declineUrl: string;
}

/**
 * Approving or declining, or, once that is done, who did it, when and why.
 *
 * Decided once. A family that was declined applies again; an approval
 * made by mistake is undone at enrollment.
 */
export function DecisionCard({
    studentName,
    decision,
    canDecide,
    approveUrl,
    declineUrl,
}: DecisionCardProps) {
    const refusal = usePage().props.errors.decision;

    if (decision !== null) {
        return <Decided decision={decision} />;
    }

    return (
        <Card
            title="Decision"
            description="Approving makes them a student of your school, with a student number, and invites the guardian to their own account. The guardian is emailed either way."
        >
            {refusal && (
                <div className="mb-4">
                    <Alert tone="error" title="Not saved">
                        {refusal}
                    </Alert>
                </div>
            )}

            {canDecide && (
                <div className="flex flex-wrap gap-2">
                    <Button data-hs-overlay={`#${APPROVE_MODAL}`}>Approve</Button>
                    <Button variant="ghost-destructive" data-hs-overlay={`#${DECLINE_MODAL}`}>
                        Decline
                    </Button>
                </div>
            )}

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
                            onClick={() => router.post(approveUrl, {}, { preserveScroll: true })}
                        >
                            Approve
                        </Button>
                    </>
                }
            />

            <DeclineModal studentName={studentName} submitUrl={declineUrl} />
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
