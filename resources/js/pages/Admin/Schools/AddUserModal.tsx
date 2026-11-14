import { useForm } from '@inertiajs/react';
import { Button, Checkbox, Field, Input, Modal, closeOverlay } from '@/components/ui';

export const ADD_USER_MODAL = 'add-school-user';

interface AddUserModalProps {
    roles: { id: number; name: string }[];
    submitUrl: string;
}

/**
 * Adding someone to the school with their roles. They get an email and
 * choose their own password, the same as when the school invites them.
 */
export function AddUserModal({ roles, submitUrl }: AddUserModalProps) {
    const form = useForm({ name: '', email: '', roles: [] as number[] });

    const toggle = (id: number, checked: boolean) =>
        form.setData('roles', checked ? [...form.data.roles, id] : form.data.roles.filter((item) => item !== id));

    const submit = () =>
        form.post(submitUrl, {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                closeOverlay(ADD_USER_MODAL);
            },
        });

    return (
        <Modal
            id={ADD_USER_MODAL}
            title="Add a user"
            description="They will get an email with a link to choose their own password."
            footer={
                <>
                    <Button variant="secondary" data-hs-overlay={`#${ADD_USER_MODAL}`}>
                        Cancel
                    </Button>
                    <Button loading={form.processing} onClick={submit}>
                        Add and send invite
                    </Button>
                </>
            }
        >
            <div className="space-y-4">
                <Field label="Name" htmlFor="user-name" error={form.errors.name} required>
                    <Input
                        id="user-name"
                        value={form.data.name}
                        hasError={Boolean(form.errors.name)}
                        onChange={(event) => form.setData('name', event.target.value)}
                    />
                </Field>

                <Field label="Email" htmlFor="user-email" error={form.errors.email} required>
                    <Input
                        id="user-email"
                        type="email"
                        value={form.data.email}
                        hasError={Boolean(form.errors.email)}
                        onChange={(event) => form.setData('email', event.target.value)}
                    />
                </Field>

                <fieldset>
                    <legend className="text-foreground mb-2 text-sm font-medium">
                        Roles
                        <span className="text-destructive ms-0.5" aria-hidden="true">
                            *
                        </span>
                    </legend>
                    <div className="grid gap-3 sm:grid-cols-2">
                        {roles.map((role) => (
                            <Checkbox
                                key={role.id}
                                id={`add-user-role-${role.id}`}
                                label={role.name}
                                checked={form.data.roles.includes(role.id)}
                                onChange={(event) => toggle(role.id, event.target.checked)}
                            />
                        ))}
                    </div>
                    {form.errors.roles && <p className="text-destructive mt-2 text-xs">{form.errors.roles}</p>}
                </fieldset>
            </div>
        </Modal>
    );
}
