import { Head, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button, Card, Field, ImageUpload, Input } from '@/components/ui';
import { AdminShell } from '../AdminShell';

interface CreateProps {
    submitUrl: string;
    cancelUrl: string;
    dashboardUrl: string;
    logoutUrl: string;
    /** e.g. "localhost:8000". Comes from the server so this screen never
        has to know which environment it is running in. */
    baseDomain: string;
    maxLogoKilobytes: number;
}

/**
 * The form that creates a school.
 *
 * Only the school admin's email is asked for, not their name: the person
 * types their own name when they accept the invite, so the name that ends up
 * on records and history is spelt by whoever it belongs to.
 */
export default function Create({
    submitUrl,
    cancelUrl,
    dashboardUrl,
    logoutUrl,
    baseDomain,
    maxLogoKilobytes,
}: CreateProps) {
    const form = useForm<{
        subdomain: string;
        name: string;
        prefix: string;
        logo: File | null;
        admin_email: string;
    }>({
        subdomain: '',
        name: '',
        prefix: '',
        logo: null,
        admin_email: '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(submitUrl);
    };

    return (
        <AdminShell dashboardUrl={dashboardUrl} logoutUrl={logoutUrl}>
            <Head title="Create a school" />

            <div className="mx-auto max-w-2xl">
                <div className="text-center">
                    <h1 className="text-foreground text-xl font-semibold">Create a school</h1>
                    <p className="text-muted-foreground mt-1 text-sm">
                        The school starts out pending setup. Its admin is emailed an invite to
                        finish it.
                    </p>
                </div>

                <div className="mt-6">
                    <Card>
                        <form onSubmit={submit} className="space-y-5">
                            <Field
                                layout="side"
                                label="School name"
                                htmlFor="name"
                                error={form.errors.name}
                                required
                            >
                                <Input
                                    id="name"
                                    autoFocus
                                    value={form.data.name}
                                    hasError={Boolean(form.errors.name)}
                                    onChange={(event) => form.setData('name', event.target.value)}
                                />
                            </Field>

                            <Field
                                layout="side"
                                label="Web address"
                                htmlFor="subdomain"
                                error={form.errors.subdomain}
                                required
                                /* Shown as it is typed so there is no doubt what
                               the school's address will be. */
                                help={
                                    <>
                                        The school will be reached at{' '}
                                        <span className="text-foreground font-medium">
                                            {form.data.subdomain || 'your-school'}.{baseDomain}
                                        </span>
                                        . This cannot be changed later.
                                    </>
                                }
                            >
                                <Input
                                    id="subdomain"
                                    placeholder="mpnhs"
                                    value={form.data.subdomain}
                                    hasError={Boolean(form.errors.subdomain)}
                                    onChange={(event) =>
                                        form.setData('subdomain', event.target.value.toLowerCase())
                                    }
                                />
                            </Field>

                            <Field
                                layout="side"
                                label="School prefix"
                                htmlFor="prefix"
                                error={form.errors.prefix}
                                required
                                help="A short code, e.g. SJ. Used in student numbers. This cannot be changed later."
                            >
                                <Input
                                    id="prefix"
                                    placeholder="SJ"
                                    value={form.data.prefix}
                                    hasError={Boolean(form.errors.prefix)}
                                    onChange={(event) => form.setData('prefix', event.target.value)}
                                />
                            </Field>

                            <Field
                                layout="side"
                                label="Logo"
                                htmlFor="logo"
                                error={form.errors.logo}
                                required
                                help={`PNG or JPG, up to ${Math.round(maxLogoKilobytes / 1024)} MB.`}
                            >
                                <ImageUpload
                                    id="logo"
                                    file={form.data.logo}
                                    label="The school's logo"
                                    hasError={Boolean(form.errors.logo)}
                                    onChange={(file) => form.setData('logo', file)}
                                />
                            </Field>

                            <Field
                                layout="side"
                                label="School admin's email"
                                htmlFor="admin_email"
                                error={form.errors.admin_email}
                                required
                                help="They are emailed an invite and choose their own name and password."
                            >
                                <Input
                                    id="admin_email"
                                    type="email"
                                    value={form.data.admin_email}
                                    hasError={Boolean(form.errors.admin_email)}
                                    onChange={(event) =>
                                        form.setData('admin_email', event.target.value)
                                    }
                                />
                            </Field>

                            <div className="flex items-center justify-end gap-x-2 pt-2">
                                <Button
                                    type="button"
                                    variant="ghost"
                                    onClick={() => router.visit(cancelUrl)}
                                >
                                    Cancel
                                </Button>
                                <Button type="submit" loading={form.processing}>
                                    Create school
                                </Button>
                            </div>
                        </form>
                    </Card>
                </div>
            </div>
        </AdminShell>
    );
}
