import { Head, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Alert, Button, Card, Field, Input } from '@/components/ui';
import { SchoolMasthead } from './SchoolMasthead';

interface InvitationProps {
    schoolName: string;
    logoUrl: string;
    /** Null when the link is no longer good for anything. */
    email: string | null;
    /** Filled in for a staff invite, where whoever invited them typed it. */
    name: string;
    valid: boolean;
    /** A guardian's invite, from approving their child, rather than a staff one. */
    guardian: boolean;
    submitUrl: string;
    loginUrl: string;
}

/**
 * The screen the emailed invite link opens.
 *
 * A used or expired link lands here too, with a plain explanation instead of
 * the form. An error page would leave the person holding a dead link and
 * nothing to do about it.
 */
export default function Invitation({
    schoolName,
    logoUrl,
    email,
    name,
    valid,
    guardian,
    submitUrl,
    loginUrl,
}: InvitationProps) {
    const form = useForm({
        name,
        password: '',
        password_confirmation: '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();

        form.post(submitUrl, {
            onFinish: () => form.reset('password', 'password_confirmation'),
        });
    };

    return (
        <div className="flex min-h-screen items-center justify-center p-6">
            <Head title={`Set up your account · ${schoolName}`} />

            <div className="w-full max-w-sm">
                <SchoolMasthead
                    schoolName={schoolName}
                    logoUrl={logoUrl}
                    tagline={valid ? 'Set up your account to get started.' : undefined}
                />

                <Card>
                    {valid ? (
                        <form onSubmit={submit} className="space-y-4">
                            <Field label="Email address" htmlFor="email">
                                {/* Shown so the person knows which account
                                    this is, but fixed: the invite was issued
                                    to this address and no other. */}
                                <Input id="email" type="email" value={email ?? ''} disabled />
                            </Field>

                            <Field
                                label="Your name"
                                htmlFor="name"
                                error={form.errors.name}
                                required
                                help={
                                    guardian
                                        ? 'How the school will address you.'
                                        : 'This is the name that will appear on everything you do.'
                                }
                            >
                                <Input
                                    id="name"
                                    autoFocus
                                    autoComplete="name"
                                    value={form.data.name}
                                    hasError={Boolean(form.errors.name)}
                                    onChange={(event) => form.setData('name', event.target.value)}
                                />
                            </Field>

                            <Field
                                label="Password"
                                htmlFor="password"
                                error={form.errors.password}
                                required
                            >
                                <Input
                                    id="password"
                                    type="password"
                                    autoComplete="new-password"
                                    value={form.data.password}
                                    hasError={Boolean(form.errors.password)}
                                    onChange={(event) =>
                                        form.setData('password', event.target.value)
                                    }
                                />
                            </Field>

                            <Field
                                label="Confirm password"
                                htmlFor="password_confirmation"
                                required
                            >
                                <Input
                                    id="password_confirmation"
                                    type="password"
                                    autoComplete="new-password"
                                    value={form.data.password_confirmation}
                                    onChange={(event) =>
                                        form.setData('password_confirmation', event.target.value)
                                    }
                                />
                            </Field>

                            <div className="pt-1 [&>button]:w-full">
                                <Button type="submit" loading={form.processing} size="lg">
                                    Create my account
                                </Button>
                            </div>
                        </form>
                    ) : (
                        <div className="space-y-4">
                            <Alert tone="warning" title="This invitation can no longer be used.">
                                It may have expired, or it may already have been used to create an
                                account. Ask whoever invited you to send a new one.
                            </Alert>

                            <div className="[&>button]:w-full">
                                <Button variant="secondary" onClick={() => router.visit(loginUrl)}>
                                    Go to sign in
                                </Button>
                            </div>
                        </div>
                    )}
                </Card>
            </div>
        </div>
    );
}
