import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button, Card } from '@/components/ui';
import { RolePicker } from './RolePicker';
import type { RoleChoice, StaffRow } from './types';

interface StaffRolesCardProps {
    staff: StaffRow;
    roles: RoleChoice[];
    submitUrl: string;
    editable: boolean;
}

/** What this person can do: every role they hold, all added together. */
export function StaffRolesCard({ staff, roles, submitUrl, editable }: StaffRolesCardProps) {
    const form = useForm({ roles: staff.roleIds });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(submitUrl, { preserveScroll: true });
    };

    return (
        <form onSubmit={submit}>
            <Card
                title="Roles"
                description="They can do everything any of their roles allows."
                footer={
                    editable && (
                        <div className="flex justify-end">
                            <Button type="submit" size="sm" loading={form.processing}>
                                Save roles
                            </Button>
                        </div>
                    )
                }
            >
                <RolePicker
                    roles={roles}
                    selected={form.data.roles}
                    onChange={(selected) => form.setData('roles', selected)}
                    error={form.errors.roles}
                    disabled={!editable}
                />
            </Card>
        </form>
    );
}
