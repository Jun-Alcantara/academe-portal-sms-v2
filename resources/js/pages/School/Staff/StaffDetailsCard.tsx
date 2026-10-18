import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button, Card, Field, Input } from '@/components/ui';
import type { StaffRow } from './types';

interface StaffDetailsCardProps {
    staff: StaffRow;
    submitUrl: string;
    /** False when this person is beyond the reach of whoever is looking. */
    editable: boolean;
}

/**
 * A staff member's name, and their email until they join.
 *
 * Once they have accepted, the email is how they sign in and stays as it is.
 * Before that, changing it is how a mistyped address gets fixed, and a fresh
 * link goes to the new one.
 */
export function StaffDetailsCard({ staff, submitUrl, editable }: StaffDetailsCardProps) {
    const form = useForm({ name: staff.name, email: staff.email });
    const emailEditable = editable && staff.status === 'invited';

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(submitUrl, { preserveScroll: true });
    };

    return (
        <form onSubmit={submit}>
            <Card
                title="Details"
                footer={
                    editable && (
                        <div className="flex justify-end">
                            <Button type="submit" size="sm" loading={form.processing}>
                                Save details
                            </Button>
                        </div>
                    )
                }
            >
                <div className="space-y-4">
                    <Field label="Name" htmlFor="staff-name" error={form.errors.name} required>
                        <Input
                            id="staff-name"
                            value={form.data.name}
                            disabled={!editable}
                            hasError={Boolean(form.errors.name)}
                            onChange={(event) => form.setData('name', event.target.value)}
                        />
                    </Field>

                    <Field
                        label="Email"
                        htmlFor="staff-email"
                        error={form.errors.email}
                        help={emailHelp(staff, emailEditable)}
                    >
                        <Input
                            id="staff-email"
                            type="email"
                            value={form.data.email}
                            disabled={!emailEditable}
                            hasError={Boolean(form.errors.email)}
                            onChange={(event) => form.setData('email', event.target.value)}
                        />
                    </Field>
                </div>
            </Card>
        </form>
    );
}

function emailHelp(staff: StaffRow, editable: boolean): string {
    if (editable) {
        return 'Changing it sends a new invite to the new address. The old link stops working.';
    }

    return staff.status === 'deactivated'
        ? 'Reactivate them to change anything about their invite.'
        : 'The email cannot be changed once they have joined.';
}
