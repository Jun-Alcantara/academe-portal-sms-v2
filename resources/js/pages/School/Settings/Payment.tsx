import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui';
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

/**
 * How the school takes payment: Academe Portal's own page, or its own
 * accounts with its own instructions.
 *
 * Choosing the Academe Portal page keeps the school's own instructions and
 * payment methods. The cashier still records payments through those
 * methods, and switching back finds them as they were.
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

    const save = () => {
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
        </SchoolShell>
    );
}
