import { Head, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Alert, Button, Card, Checkbox, Field, Input } from '@/components/ui';
import { SchoolMasthead } from './SchoolMasthead';

interface LoginProps {
    schoolName: string;
    logoUrl: string;
    submitUrl: string;
}

/**
 * Where a school's own staff sign in, on that school's address.
 *
 * No sign-up link: every account in SMS v2 comes from an invite. No
 * forgot-password link yet either. That is its own piece of work, and it
 * has to serve guardians as well as staff.
 */
export default function Login({ schoolName, logoUrl, submitUrl }: LoginProps) {
    const form = useForm({
        email: '',
        password: '',
        remember: false,
    });

    /*
     * A wrong email, a wrong password, and an account belonging to another
     * school all come back as one message under `credentials`, so none of them
     * can be used to find out which accounts exist or where.
     */
    const refusal = usePage().props.errors.credentials;

    const submit = (event: FormEvent) => {
        event.preventDefault();

        form.post(submitUrl, {
            onFinish: () => form.reset('password'),
        });
    };

    return (
        <div className="flex min-h-screen items-center justify-center p-6">
            <Head title={`Sign in · ${schoolName}`} />

            <div className="w-full max-w-sm">
                <SchoolMasthead
                    schoolName={schoolName}
                    logoUrl={logoUrl}
                    tagline="Sign in to continue."
                />

                <Card>
                    <form onSubmit={submit} className="space-y-4">
                        {refusal && <Alert tone="error" title={refusal} />}

                        <Field
                            label="Email address"
                            htmlFor="email"
                            error={form.errors.email}
                            required
                        >
                            <Input
                                id="email"
                                name="email"
                                type="email"
                                autoComplete="username"
                                autoFocus
                                required
                                value={form.data.email}
                                hasError={Boolean(form.errors.email)}
                                onChange={(event) => form.setData('email', event.target.value)}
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
                                name="password"
                                type="password"
                                autoComplete="current-password"
                                required
                                value={form.data.password}
                                hasError={Boolean(form.errors.password)}
                                onChange={(event) => form.setData('password', event.target.value)}
                            />
                        </Field>

                        <Checkbox
                            id="remember"
                            name="remember"
                            label="Keep me signed in"
                            help="Only on a computer that is yours alone."
                            checked={form.data.remember}
                            onChange={(event) => form.setData('remember', event.target.checked)}
                        />

                        <div className="pt-1 [&>button]:w-full">
                            <Button type="submit" loading={form.processing} size="lg">
                                Sign in
                            </Button>
                        </div>
                    </form>
                </Card>
            </div>
        </div>
    );
}
