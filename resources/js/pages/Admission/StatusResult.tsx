import { router } from '@inertiajs/react';
import { Badge, Button, ButtonLink, Card, DetailList } from '@/components/ui';

export interface ApplicationStatus {
    reference: string;
    studentName: string;
    schoolYear: string;
    gradeLevel: string;
    /** Submitted, Needs changes, Waiting list, Approved, Enrolled or Declined. */
    status: string;
    tone: 'success' | 'warning' | 'error' | 'info' | 'neutral';
    message: string;
    /** The school's note, its next steps once approved, or its reason when declined. */
    noteTitle: string | null;
    note: string | null;
    /** Set only while the school is waiting on the family's changes. */
    updateUrl: string | null;
}

/** Where one application stands now, and nothing else from it. */
export function StatusResult({
    application,
    forgetUrl,
}: {
    application: ApplicationStatus;
    forgetUrl: string;
}) {
    return (
        <Card title={`Application ${application.reference}`}>
            <div className="space-y-5 text-sm">
                <DetailList
                    items={[
                        { key: 'student', label: 'Student', value: application.studentName },
                        { key: 'year', label: 'School year', value: application.schoolYear },
                        { key: 'grade', label: 'Grade level', value: application.gradeLevel },
                        {
                            key: 'status',
                            label: 'Status',
                            value: (
                                <span className="flex flex-col items-start gap-1.5">
                                    <Badge tone={application.tone}>{application.status}</Badge>
                                    {application.message}
                                </span>
                            ),
                        },
                    ]}
                />

                {/* Padded, because the list above runs into the card's padding by design. */}
                <div className="space-y-5 pt-2">
                    {application.note && (
                        <div className="bg-muted rounded-xl px-4 py-3">
                            <p className="text-muted-foreground text-xs">{application.noteTitle}</p>
                            <p className="text-foreground mt-1 whitespace-pre-line">{application.note}</p>
                        </div>
                    )}

                    <div className="flex flex-wrap gap-2">
                        {application.updateUrl && (
                            <ButtonLink href={application.updateUrl}>Update application</ButtonLink>
                        )}
                        <Button variant="secondary" onClick={() => router.post(forgetUrl)}>
                            Check another application
                        </Button>
                    </div>
                </div>
            </div>
        </Card>
    );
}
