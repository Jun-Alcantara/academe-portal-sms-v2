import { Head, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Alert, Button, Card, Checkbox, Field, Input } from '@/components/ui';

interface LoginProps {
    /** Where the form posts. Built from a named route on the server. */
    submitUrl: string;
}

/**
 * Where the Super Admin signs in.
 *
 * There is no sign-up link and no forgot-password link: SMS v2 creates no
 * account through the website, and password resets are a separate piece of
 * work that has to serve school staff and guardians too.
 */
export default function Login({ submitUrl }: LoginProps) {
    const form = useForm({
        email: '',
        password: '',
        remember: false,
    });

    /*
     * A wrong email and a wrong password come back as one message under
     * `credentials`, so neither can be used to find out which accounts exist,
     * and it is not pinned to a box it is not about. Being signed out for too
     * many tries arrives the same way. Read from the page's own errors rather
     * than the form's, since no field of that name is ever sent.
     */
    const refusal = usePage().props.errors.credentials;

    const submit = (event: FormEvent) => {
        event.preventDefault();

        form.post(submitUrl, {
            // The typed email stays so it does not have to be retyped; the
            // password never survives a failed attempt.
            onFinish: () => form.reset('password'),
        });
    };

    return (
        <div className="flex min-h-screen items-center justify-center p-6">
            <Head title="Sign in" />

            <div className="w-full max-w-sm">
                <div className="mb-6 text-center">
                    <h1 className="text-foreground text-xl font-semibold">SMS v2</h1>
                    <p className="text-muted-foreground mt-1 text-sm">
                        Sign in to manage every school.
                    </p>
                </div>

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

                        {/* The shared Button takes no class of its own, so the
                            full width is set from the wrapper. */}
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
