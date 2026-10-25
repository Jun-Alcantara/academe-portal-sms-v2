import { Link, router } from '@inertiajs/react';
import { Badge, Button, Card, FactGrid } from '@/components/ui';
import { CancelEnrollmentModal } from './CancelEnrollmentModal';
import type { YearRecord } from './types';

export interface StudentSummary {
    name: string;
    number: string;
    birthdate: string;
    gender: string;
}

/**
 * The top of a student's page: who they are, where they are placed in
 * their latest school year and where they stand in it, with the one thing
 * to do next: Enroll while they are waiting, Cancel enrollment once in.
 */
export function StudentHeader({
    student,
    current,
    applicationUrl,
}: {
    student: StudentSummary;
    /** The latest school year's record. Null for a student with none yet. */
    current: YearRecord | null;
    applicationUrl: string | null;
}) {
    const cancelModal = current ? `cancel-enrollment-${current.id}` : '';

    return (
        <Card>
            <div className="flex flex-wrap items-start justify-between gap-4">
                <div className="min-w-0">
                    <div className="flex flex-wrap items-center gap-3">
                        <h1 className="text-foreground text-xl font-semibold">{student.name}</h1>
                        {current && <Badge tone={current.statusTone}>{current.status}</Badge>}
                    </div>
                    {applicationUrl && (
                        <Link
                            href={applicationUrl}
                            className="text-primary mt-1 inline-block text-sm hover:underline"
                        >
                            View application
                        </Link>
                    )}
                </div>

                {current?.enrollUrl && (
                    <Button onClick={() => router.visit(current.enrollUrl as string)}>
                        Enroll
                    </Button>
                )}
                {current?.cancelUrl && (
                    <Button
                        variant="ghost-destructive"
                        size="sm"
                        data-hs-overlay={`#${cancelModal}`}
                    >
                        Cancel enrollment
                    </Button>
                )}
            </div>

            <div className="mt-5">
                <FactGrid
                    facts={[
                        { key: 'number', label: 'Student number', value: student.number },
                        { key: 'year', label: 'School year', value: current?.schoolYear },
                        { key: 'grade', label: 'Grade level', value: current?.gradeLevel },
                        { key: 'section', label: 'Section', value: section(current) },
                        { key: 'gender', label: 'Gender', value: student.gender },
                        { key: 'born', label: 'Born', value: student.birthdate },
                    ]}
                />
            </div>

            {current?.cancelUrl && (
                <CancelEnrollmentModal
                    id={cancelModal}
                    studentName={student.name}
                    schoolYear={current.schoolYear}
                    submitUrl={current.cancelUrl}
                />
            )}
        </Card>
    );
}

/** The section, with its adviser under it once there is one. */
function section(current: YearRecord | null) {
    if (!current?.section) {
        return null;
    }

    return (
        <>
            {current.section}
            <span className="text-muted-foreground block text-xs">
                {current.adviser ? `Adviser: ${current.adviser}` : 'No adviser yet'}
            </span>
        </>
    );
}
