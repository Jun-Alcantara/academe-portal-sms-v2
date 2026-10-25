import { router } from '@inertiajs/react';
import { Badge, Button, Card, DetailList } from '@/components/ui';
import { CancelEnrollmentModal } from './CancelEnrollmentModal';
import type { YearRecord } from './types';

/**
 * Where the student is placed this year and where they stand, with the
 * one thing to do next: Enroll while they are waiting, Cancel enrollment
 * once they are in.
 */
export function PlacementCard({
    record,
    studentName,
}: {
    record: YearRecord;
    studentName: string;
}) {
    const cancelModal = `cancel-enrollment-${record.id}`;

    return (
        <Card
            title={record.schoolYear}
            actions={<Badge tone={record.statusTone}>{record.status}</Badge>}
            footer={
                record.enrollUrl ? (
                    <Button onClick={() => router.visit(record.enrollUrl as string)}>Enroll</Button>
                ) : record.cancelUrl ? (
                    <Button
                        variant="ghost-destructive"
                        size="sm"
                        data-hs-overlay={`#${cancelModal}`}
                    >
                        Cancel enrollment
                    </Button>
                ) : undefined
            }
        >
            <DetailList
                blank="Not yet"
                items={[
                    { key: 'grade', label: 'Grade level', value: record.gradeLevel },
                    { key: 'section', label: 'Section', value: record.section },
                    {
                        key: 'adviser',
                        label: 'Adviser',
                        value: record.isEnrolled ? (record.adviser ?? 'No adviser yet') : null,
                    },
                    {
                        key: 'plan',
                        label: 'Payment plan',
                        value: record.plan ?? 'Staff will choose',
                    },
                    { key: 'paid', label: 'Payment', value: record.paymentStatus },
                ]}
            />

            {record.cancelUrl && (
                <CancelEnrollmentModal
                    id={cancelModal}
                    studentName={studentName}
                    schoolYear={record.schoolYear}
                    submitUrl={record.cancelUrl}
                />
            )}
        </Card>
    );
}
