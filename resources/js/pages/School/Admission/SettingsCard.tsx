import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button, Card, Field, Switch, Textarea } from '@/components/ui';
import type { AdmissionSettings } from './types';

/** The school's own settings for its admission form. */
export function SettingsCard({
    settings,
    saveUrl,
}: {
    settings: AdmissionSettings;
    saveUrl: string;
}) {
    const form = useForm({
        privacy_text: settings.privacyText,
        parents_pick_plan: settings.parentsPickPlan,
        next_steps: settings.nextSteps,
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(saveUrl, { preserveScroll: true });
    };

    return (
        <Card title="Form settings" description="How the admission form behaves for every school year.">
            <form onSubmit={submit} className="space-y-5">
                <Switch
                    id="parents-pick-plan"
                    label="Parents pick the payment plan"
                    help="On: the form shows the schedule of fees and the parent chooses a plan. Off: the form shows no prices, and staff choose the plan at enrollment."
                    checked={form.data.parents_pick_plan}
                    onChange={(event) => form.setData('parents_pick_plan', event.target.checked)}
                />

                <Field
                    label="Privacy text"
                    htmlFor="privacy-text"
                    help="Shown at the top of the form. Leave it empty to show nothing."
                    error={form.errors.privacy_text}
                >
                    <Textarea
                        id="privacy-text"
                        rows={5}
                        value={form.data.privacy_text}
                        hasError={Boolean(form.errors.privacy_text)}
                        onChange={(event) => form.setData('privacy_text', event.target.value)}
                    />
                </Field>

                <Field
                    label="Next steps after approval"
                    htmlFor="next-steps"
                    help="What the application status page tells a family once you approve them. Leave it empty to use the standard text."
                    error={form.errors.next_steps}
                >
                    <Textarea
                        id="next-steps"
                        rows={4}
                        value={form.data.next_steps}
                        hasError={Boolean(form.errors.next_steps)}
                        onChange={(event) => form.setData('next_steps', event.target.value)}
                    />
                </Field>

                <Button type="submit" loading={form.processing} disabled={!form.isDirty}>
                    Save settings
                </Button>
            </form>
        </Card>
    );
}
