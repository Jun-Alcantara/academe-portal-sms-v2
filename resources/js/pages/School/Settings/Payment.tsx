import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { Button, Modal, openOverlay } from '@/components/ui';
import { SchoolShell } from '../SchoolShell';
import { OwnInstructionsFields } from './OwnInstructionsFields';
import { PaymentModeChoice } from './PaymentModeChoice';
import {
    asMethodRow,
    asPayload,
    type PaymentMethodProp,
    type PaymentMode,
    type PaymentSettingsDraft,
} from './paymentSettings';

interface Props {
    mode: PaymentMode;
    instructions: string;
    recipients: string;
    methods: PaymentMethodProp[];
    categories: { value: string; label: string }[];
    saveUrl: string;
    logoutUrl: string;
}

const CONFIRM_SWITCH = 'confirm-switch-to-portal';

/**
 * How the school takes payment: Academe Portal's own page, or its own
 * accounts with its own instructions.
 *
 * Saving the Academe Portal page deletes the school's own instructions,
 * accounts, QR codes and notification addresses on the server. Picking the
 * card only hides them, so nothing is lost until Save, and Save asks first.
 */
export default function Payment({
    mode,
    instructions,
    recipients,
    methods,
    categories,
    saveUrl,
    logoutUrl,
}: Props) {
    const [draft, setDraft] = useState<PaymentSettingsDraft>(() => ({
        mode,
        instructions,
        recipients,
        methods: methods.map(asMethodRow),
    }));
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);

    const send = () => {
        setProcessing(true);
        router.post(saveUrl, asPayload(draft), {
            forceFormData: true,
            preserveScroll: true,
            // Kept, so a refused save leaves every box as it was typed.
            preserveState: true,
            onError: setErrors,
            onSuccess: (page) => {
                const props = page.props as unknown as Props;
                setDraft({
                    mode: props.mode,
                    instructions: props.instructions,
                    recipients: props.recipients,
                    methods: props.methods.map(asMethodRow),
                });
                setErrors({});
            },
            onFinish: () => setProcessing(false),
        });
    };

    // Only worth asking when there is something saved to lose.
    const save = () =>
        draft.mode === 'academe_portal' && mode === 'instructions'
            ? openOverlay(CONFIRM_SWITCH)
            : send();

    return (
        <SchoolShell logoutUrl={logoutUrl}>
            <Head title="Payment settings" />

            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="text-foreground text-xl font-semibold">Payment settings</h1>
                    <p className="text-muted-foreground mt-1 max-w-2xl text-sm">
                        How families pay your school.
                    </p>
                </div>

                <Button onClick={save} disabled={processing}>
                    {processing ? 'Saving…' : 'Save payment settings'}
                </Button>
            </div>

            <div className="mt-6 max-w-4xl space-y-6">
                <PaymentModeChoice
                    mode={draft.mode}
                    onChange={(next) => setDraft({ ...draft, mode: next })}
                />

                {draft.mode === 'instructions' && (
                    <OwnInstructionsFields
                        draft={draft}
                        categories={categories}
                        errors={errors}
                        onChange={setDraft}
                    />
                )}
            </div>

            <Modal
                id={CONFIRM_SWITCH}
                title="Switch to the Academe Portal Payment Page?"
                description="Your payment instructions, payment methods, their QR codes and the notification emails will be deleted. This cannot be undone."
                footer={
                    <>
                        <Button variant="secondary" data-hs-overlay={`#${CONFIRM_SWITCH}`}>
                            Cancel
                        </Button>
                        <Button
                            variant="destructive"
                            data-hs-overlay={`#${CONFIRM_SWITCH}`}
                            onClick={send}
                        >
                            Delete and switch
                        </Button>
                    </>
                }
            />
        </SchoolShell>
    );
}
