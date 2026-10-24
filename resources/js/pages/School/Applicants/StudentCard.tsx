import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Badge, Button, Card, Field, Input } from '@/components/ui';
import type { ApprovedStudent } from './types';

interface StudentCardProps {
    student: ApprovedStudent;
    canEditNumber: boolean;
}

/**
 * The student an approval made: their number, which staff with Edit
 * student numbers may correct, and who their guardians are.
 *
 * Of a guardian, a school sees only their name and how to reach them.
 */
export function StudentCard({ student, canEditNumber }: StudentCardProps) {
    const form = useForm({ student_number: student.number });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(student.numberUrl, { preserveScroll: true });
    };

    return (
        <Card title="Student">
            <form onSubmit={submit}>
                <Field
                    label="Student number"
                    htmlFor="student-number"
                    error={form.errors.student_number}
                    help={
                        canEditNumber
                            ? 'Must not be used by any other student at your school.'
                            : undefined
                    }
                >
                    <div className="flex gap-2">
                        <Input
                            id="student-number"
                            value={form.data.student_number}
                            disabled={!canEditNumber}
                            hasError={Boolean(form.errors.student_number)}
                            onChange={(event) => form.setData('student_number', event.target.value)}
                        />
                        {canEditNumber && (
                            <Button
                                type="submit"
                                variant="secondary"
                                loading={form.processing}
                                disabled={form.data.student_number === student.number}
                            >
                                Save
                            </Button>
                        )}
                    </div>
                </Field>
            </form>

            <p className="text-muted-foreground mt-5 text-xs font-medium tracking-wide uppercase">
                Guardians
            </p>
            <ul className="mt-2 space-y-3">
                {student.guardians.map((guardian) => (
                    <li key={guardian.id} className="min-w-0">
                        <p className="text-foreground font-medium">
                            {guardian.name}
                            {guardian.relationship && (
                                <span className="text-muted-foreground font-normal">
                                    {' '}
                                    &middot; {guardian.relationship}
                                </span>
                            )}
                        </p>
                        <p className="text-muted-foreground truncate">{guardian.email}</p>
                        {!guardian.joined && (
                            <div className="mt-1">
                                <Badge tone="warning">Has not set up their account yet</Badge>
                            </div>
                        )}
                    </li>
                ))}
            </ul>
        </Card>
    );
}
