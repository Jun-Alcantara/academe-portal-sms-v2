import { useForm } from '@inertiajs/react';
import { Card, Field, FileInput, Input } from '@/components/ui';
import { SetupShell, type WizardProps } from './SetupShell';
import { StepActions } from './StepActions';

interface Props extends WizardProps {
    details: { name: string; logoUrl: string; prefix: string };
    maxLogoKilobytes: number;
}

/**
 * Step one. The Super Admin typed this school's name and code and picked its
 * logo, which means all three may well be wrong — a name spelt from an email
 * address, a logo sent in a hurry. This is the school's chance to fix them,
 * and for the code it is the only one.
 */
export default function SchoolDetails({ details, maxLogoKilobytes, ...wizard }: Props) {
    const form = useForm<{ name: string; prefix: string; logo: File | null }>({
        name: details.name,
        prefix: details.prefix,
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
                            label="School code"
                            htmlFor="prefix"
                            required
                            error={form.errors.prefix}
                            help="Letters and numbers only, e.g. MPES. It goes inside every student number your school gives out, so this is the last chance to change it — once your school is open it is fixed."
                        >
                            <Input
                                id="prefix"
                                value={form.data.prefix}
                                maxLength={10}
                                hasError={Boolean(form.errors.prefix)}
                                onChange={(event) =>
                                    form.setData('prefix', event.target.value.toUpperCase())
                                }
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
                    </div>
                </Card>

                <StepActions processing={form.processing} />
            </form>
        </SetupShell>
    );
}
