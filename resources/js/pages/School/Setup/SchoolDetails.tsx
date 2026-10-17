import { useForm } from '@inertiajs/react';
import { Card, Field, FileInput, Input } from '@/components/ui';
import { SetupShell, type WizardProps } from './SetupShell';
import { StepActions } from './StepActions';

interface Props extends WizardProps {
    details: { name: string; logoUrl: string; prefix: string; host: string };
    maxLogoKilobytes: number;
}

/**
 * Step one. The Super Admin typed this school's name and picked its logo,
 * which means both may well be wrong — a name spelt from an email address, a
 * logo sent in a hurry. This is the school's first chance to fix them.
 */
export default function SchoolDetails({ details, maxLogoKilobytes, ...wizard }: Props) {
    const form = useForm<{ name: string; logo: File | null }>({
        name: details.name,
        logo: null,
    });

    return (
        <SetupShell {...wizard}>
            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    form.post(window.location.pathname, { forceFormData: true });
                }}
            >
                <Card>
                    <div className="space-y-5">
                        <Field
                            label="School name"
                            htmlFor="name"
                            required
                            error={form.errors.name}
                            help="How your school is named on every screen, report and receipt."
                        >
                            <Input
                                id="name"
                                value={form.data.name}
                                hasError={Boolean(form.errors.name)}
                                onChange={(event) => form.setData('name', event.target.value)}
                            />
                        </Field>

                        <Field
                            label="Logo"
                            htmlFor="logo"
                            error={form.errors.logo}
                            help={`PNG or JPG, up to ${Math.floor(maxLogoKilobytes / 1024)} MB. Leave this alone to keep the one you have.`}
                        >
                            <div className="flex items-center gap-x-3">
                                <img
                                    src={details.logoUrl}
                                    alt="Your school's current logo"
                                    className="bg-muted size-10 shrink-0 rounded object-cover"
                                />
                                <FileInput
                                    id="logo"
                                    accept="image/png,image/jpeg"
                                    hasError={Boolean(form.errors.logo)}
                                    onChange={(event) =>
                                        form.setData('logo', event.target.files?.[0] ?? null)
                                    }
                                />
                            </div>
                        </Field>

                        <ReadOnlyDetails prefix={details.prefix} host={details.host} />
                    </div>
                </Card>

                <StepActions processing={form.processing} />
            </form>
        </SetupShell>
    );
}

/**
 * The two things that cannot change. Shown rather than hidden, because an
 * admin who cannot see the prefix cannot tell anyone it is wrong.
 */
function ReadOnlyDetails({ prefix, host }: { prefix: string; host: string }) {
    return (
        <div className="border-border grid gap-5 border-t pt-5 sm:grid-cols-2">
            <div>
                <p className="text-foreground text-sm font-medium">School code</p>
                <p className="text-muted-foreground mt-1 font-mono text-sm">{prefix}</p>
                <p className="text-muted-foreground mt-1.5 text-xs">
                    Used inside every student number this school gives out, so it cannot be
                    changed here.
                </p>
            </div>
            <div>
                <p className="text-foreground text-sm font-medium">Web address</p>
                <p className="text-muted-foreground mt-1 font-mono text-sm">{host}</p>
                <p className="text-muted-foreground mt-1.5 text-xs">
                    Everyone at your school signs in here. Changing it would break every link
                    already given out.
                </p>
            </div>
        </div>
    );
}
