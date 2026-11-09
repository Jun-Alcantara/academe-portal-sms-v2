import { useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Card, Field, IdCardPreview, ImagePicker, Input } from '@/components/ui';
import { LockIcon } from '../icons';
import { SetupShell, type WizardProps } from './SetupShell';
import { StepActions } from './StepActions';

interface Props extends WizardProps {
    details: { name: string; logoUrl: string; prefix: string };
    maxLogoKilobytes: number;
}

/**
 * Step one. The Super Admin typed this school's name and code and picked its
 * logo, which means all three may well be wrong: a name spelt from an email
 * address, a logo sent in a hurry. This is the school's chance to fix them,
 * and for the code it is the only one.
 *
 * A sample student ID beside the form shows what the three are for, and
 * changes as they are typed.
 */
export default function SchoolDetails({ details, maxLogoKilobytes, ...wizard }: Props) {
    const form = useForm<{ name: string; prefix: string; logo: File | null }>({
        name: details.name,
        prefix: details.prefix,
        logo: null,
    });
    const logoUrl = usePreviewUrl(form.data.logo) ?? details.logoUrl;

    return (
        <SetupShell {...wizard}>
            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    form.post(window.location.pathname, { forceFormData: true });
                }}
            >
                <div className="grid items-start gap-6 md:grid-cols-[1fr_17rem]">
                    <Card>
                        <div className="space-y-5">
                            <Field
                                label="School name"
                                htmlFor="name"
                                required
                                error={form.errors.name}
                                help="Shown on every screen, report and receipt."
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
                                help={
                                    <span className="flex items-center gap-1">
                                        <LockIcon />
                                        Letters and numbers only. Fixed once your school opens.
                                    </span>
                                }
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
                                <ImagePicker
                                    id="logo"
                                    currentUrl={details.logoUrl}
                                    label="Your school's logo"
                                    hasError={Boolean(form.errors.logo)}
                                    onChange={(file) => form.setData('logo', file)}
                                />
                            </Field>
                        </div>
                    </Card>

                    <IdCardPreview schoolName={form.data.name} prefix={form.data.prefix} logoUrl={logoUrl} />
                </div>

                <StepActions processing={form.processing} />
            </form>
        </SetupShell>
    );
}

/** An address the browser can show a picked file at, until another is picked. */
function usePreviewUrl(file: File | null): string | null {
    const [url, setUrl] = useState<string | null>(null);

    useEffect(() => {
        if (file === null) {
            setUrl(null);

            return;
        }

        const next = URL.createObjectURL(file);
        setUrl(next);

        return () => URL.revokeObjectURL(next);
    }, [file]);

    return url;
}
