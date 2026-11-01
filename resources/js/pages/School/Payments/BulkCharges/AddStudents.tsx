import { useForm } from '@inertiajs/react';
import { Alert, Button, Card } from '@/components/ui';
import { StudentChecklist } from './StudentChecklist';
import type { CheckableStudent } from './types';

/**
 * Students enrolled in a bulk charge's grade levels or sections who do not
 * have it, usually because they enrolled after it was applied. None are
 * ticked to start: adding someone is a choice made one student at a time.
 */
export function AddStudents({
    students,
    addUrl,
}: {
    students: CheckableStudent[];
    addUrl: string;
}) {
    const form = useForm<{ student_year_ids: number[] }>({ student_year_ids: [] });
    const count = form.data.student_year_ids.length;
    const errors = form.errors as Record<string, string>;

    const add = () => form.post(addUrl, { preserveScroll: true, onSuccess: () => form.reset() });

    return (
        <Card
            title="Not charged yet"
            description="Enrolled in who this charge is for, but without it. Tick anyone who should pay."
            footer={
                <div className="flex justify-end">
                    <Button loading={form.processing} disabled={count === 0} onClick={add}>
                        Add {count} {count === 1 ? 'student' : 'students'}
                    </Button>
                </div>
            }
        >
            <div className="space-y-4">
                {(errors.students ?? errors.student_year_ids) && (
                    <Alert tone="error" title={errors.students ?? errors.student_year_ids} />
                )}
                <StudentChecklist
                    idPrefix="add-student"
                    students={students}
                    ticked={form.data.student_year_ids}
                    onChange={(ticked) => form.setData('student_year_ids', ticked)}
                />
            </div>
        </Card>
    );
}
