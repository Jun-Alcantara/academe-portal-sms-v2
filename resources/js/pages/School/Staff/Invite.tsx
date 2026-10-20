import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Breadcrumb, Button, Card, Field, Input } from '@/components/ui';
import { SchoolShell } from '../SchoolShell';
import { RolePicker } from './RolePicker';
import type { RoleChoice } from './types';

interface InviteProps {
    roles: RoleChoice[];
    submitUrl: string;
    backUrl: string;
    logoutUrl: string;
}

/**
 * Bringing someone into the school: who they are and what they can do. They
 * get an email and choose their own password, so nobody here ever types one.
 */
export default function Invite({ roles, submitUrl, backUrl, logoutUrl }: InviteProps) {
    const form = useForm({ name: '', email: '', roles: [] as number[] });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(submitUrl);
    };

    return (
        <SchoolShell logoutUrl={logoutUrl}>
            <Head title="Invite staff" />

            <div className="mx-auto max-w-2xl">
                <Breadcrumb crumbs={[{ label: 'Staff', href: backUrl }, { label: 'Invite staff' }]} />

                <h1 className="text-foreground mt-3 text-xl font-semibold">Invite staff</h1>
                <p className="text-muted-foreground mt-1 text-sm">
                    They will get an email with a link to choose their own password.
                </p>

                <form onSubmit={submit} className="mt-6">
                    <Card
                        footer={
                            <div className="flex justify-end">
                                <Button type="submit" loading={form.processing}>
                                    Send invite
                                </Button>
                            </div>
                        }
                    >
                        <div className="space-y-4">
                            <Field label="Name" htmlFor="name" error={form.errors.name} required>
                                <Input
                                    id="name"
                                    autoFocus
                                    value={form.data.name}
                                    hasError={Boolean(form.errors.name)}
                                    onChange={(event) => form.setData('name', event.target.value)}
                                />
                            </Field>

                            <Field
                                label="Email"
                                htmlFor="email"
                                error={form.errors.email}
                                help="Each person needs their own email. Someone who works at two schools needs a different one for each."
                                required
                            >
                                <Input
                                    id="email"
                                    type="email"
                                    value={form.data.email}
                                    hasError={Boolean(form.errors.email)}
                                    onChange={(event) => form.setData('email', event.target.value)}
                                />
                            </Field>

                            <div>
                                <p className="text-foreground mb-2 text-sm font-medium">
                                    Roles
                                    <span className="text-destructive ms-0.5" aria-hidden="true">
                                        *
                                    </span>
                                </p>
                                <RolePicker
                                    roles={roles}
                                    selected={form.data.roles}
                                    onChange={(selected) => form.setData('roles', selected)}
                                    error={form.errors.roles}
                                />
                            </div>
                        </div>
                    </Card>
                </form>
            </div>
        </SchoolShell>
    );
}
