import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import {
    Breadcrumb,
    Button,
    Card,
    Field,
    Input,
    PermissionChecklist,
    type PermissionGroup,
} from '@/components/ui';
import { SchoolShell } from '../SchoolShell';
import { RemoveRole } from './RemoveRole';

interface EditProps {
    /** Null when making a new role. */
    role: { id: number; name: string; permissions: string[]; staffCount: number } | null;
    permissionGroups: PermissionGroup[];
    submitUrl: string;
    deleteUrl: string | null;
    backUrl: string;
    logoutUrl: string;
}

/**
 * Making or changing a role: its name, and what it allows, grouped by the
 * feature each permission belongs to.
 *
 * A change here reaches everyone who holds the role the moment it is saved,
 * which is why the screen says how many people that is.
 */
export default function Edit({
    role,
    permissionGroups,
    submitUrl,
    deleteUrl,
    backUrl,
    logoutUrl,
}: EditProps) {
    const form = useForm({ name: role?.name ?? '', permissions: role?.permissions ?? [] });
    const title = role ? `Edit ${role.name}` : 'New role';

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(submitUrl);
    };

    return (
        <SchoolShell logoutUrl={logoutUrl}>
            <Head title={title} />

            <div className="mx-auto max-w-3xl">
                <Breadcrumb crumbs={[{ label: 'Roles', href: backUrl }, { label: title }]} />

                <h1 className="text-foreground mt-3 text-xl font-semibold">{title}</h1>
                <p className="text-muted-foreground mt-1 text-sm">
                    {role
                        ? `${role.staffCount} ${role.staffCount === 1 ? 'person holds' : 'people hold'} this role. Changes reach them as soon as you save.`
                        : 'Tick what people with this role are allowed to do.'}
                </p>

                <form onSubmit={submit} className="mt-6 space-y-6">
                    <Card>
                        <Field label="Name" htmlFor="role-name" error={form.errors.name} required>
                            <Input
                                id="role-name"
                                autoFocus={!role}
                                value={form.data.name}
                                hasError={Boolean(form.errors.name)}
                                onChange={(event) => form.setData('name', event.target.value)}
                            />
                        </Field>
                    </Card>

                    <div>
                        <h2 className="text-foreground mb-3 text-sm font-semibold">
                            What this role can do
                        </h2>
                        <PermissionChecklist
                            id="role-permissions"
                            groups={permissionGroups}
                            selected={form.data.permissions}
                            onChange={(selected) => form.setData('permissions', selected)}
                        />
                        <p className="text-muted-foreground mt-2 text-xs">
                            Some of these are for features still to come. Ticking one now means
                            the role is ready for it when it arrives.
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center justify-between gap-3">
                        {role && deleteUrl ? (
                            <RemoveRole name={role.name} staffCount={role.staffCount} url={deleteUrl} />
                        ) : (
                            <span />
                        )}

                        <Button type="submit" loading={form.processing}>
                            {role ? 'Save role' : 'Create role'}
                        </Button>
                    </div>
                </form>
            </div>
        </SchoolShell>
    );
}
