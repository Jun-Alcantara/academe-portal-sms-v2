import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Alert, Button, Card, Field, Input } from '@/components/ui';

/** The two things a parent types to find their application. */
export function StatusLookup({ checkUrl, referenceExample }: { checkUrl: string; referenceExample: string }) {
    const form = useForm({ reference: '', guardian_email: '' });
    const errors = form.errors as typeof form.errors & { form?: string };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(checkUrl, { preserveScroll: true });
    };

    return (
        <Card
            title="Check your application"
            description="Type the reference number from your confirmation email, and the guardian email used on the application."
        >
            <form onSubmit={submit} className="space-y-5" noValidate>
                {errors.form && <Alert tone="error" title={errors.form} />}

                <Field label="Reference number" htmlFor="reference" error={errors.reference} required>
                    <Input
                        id="reference"
                        placeholder={`e.g. ${referenceExample}`}
                        autoComplete="off"
                        autoCapitalize="characters"
                        value={form.data.reference}
                        hasError={Boolean(errors.reference)}
                        onChange={(event) => form.setData('reference', event.target.value)}
                    />
                </Field>

                <Field label="Guardian email" htmlFor="guardian-email" error={errors.guardian_email} required>
                    <Input
                        id="guardian-email"
                        type="email"
                        autoComplete="email"
                        value={form.data.guardian_email}
                        hasError={Boolean(errors.guardian_email)}
                        onChange={(event) => form.setData('guardian_email', event.target.value)}
                    />
                </Field>

                <Button type="submit" loading={form.processing}>
                    Check status
                </Button>
            </form>
        </Card>
    );
}
