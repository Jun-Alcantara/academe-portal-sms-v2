import { Alert, Button, Card } from '@/components/ui';
import { StudentChecklist } from './StudentChecklist';
import type { CheckableStudent } from './types';

/**
 * Step two of a bulk charge: the students it would reach, all ticked to
 * start. Unticking someone leaves them out. Back returns to the charge
 * with everything as it was.
 */
export function StudentStep({
    summary,
    students,
    ticked,
    error,
    processing,
    onTick,
    onBack,
    onApply,
}: {
    /** The charge in a line, e.g. "Field trip · ₱500.00 · due Nov 20, 2026". */
    summary: string;
    students: CheckableStudent[];
    ticked: number[];
    error?: string;
    processing: boolean;
    onTick: (ticked: number[]) => void;
    onBack: () => void;
    onApply: () => void;
}) {
    const count = ticked.length;

    return (
        <Card
            title="Check the students"
            description={summary}
            footer={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <Button variant="secondary" onClick={onBack} disabled={processing}>
                        Back
                    </Button>
                    <Button loading={processing} disabled={count === 0} onClick={onApply}>
                        Apply to {count} {count === 1 ? 'student' : 'students'}
                    </Button>
                </div>
            }
        >
            <div className="space-y-4">
                {error && <Alert tone="error" title={error} />}

                {students.length === 0 ? (
                    <p className="text-muted-foreground">
                        No enrolled student matches. Go back and choose who the charge is for.
                    </p>
                ) : (
                    <StudentChecklist
                        idPrefix="bulk-student"
                        students={students}
                        ticked={ticked}
                        onChange={onTick}
                    />
                )}
            </div>
        </Card>
    );
}
