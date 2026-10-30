import { useRef } from 'react';
import { Alert, Button, Field, Input, Textarea } from '@/components/ui';
import { PlusIcon } from '../icons';
import { PaymentMethodFields } from './PaymentMethodFields';
import type { PaymentMethodRow, PaymentSettingsDraft } from './paymentSettings';

/**
 * What the school fills in when it takes payment itself. Every help text is
 * word for word from the decisions document (Fees → Online payments).
 */
export function OwnInstructionsFields({
    draft,
    categories,
    errors,
    onChange,
}: {
    draft: PaymentSettingsDraft;
    categories: { value: string; label: string }[];
    errors: Record<string, string>;
    onChange: (draft: PaymentSettingsDraft) => void;
}) {
    const nextKey = useRef(0);

    const setMethods = (methods: PaymentMethodRow[]) => onChange({ ...draft, methods });

    const add = () =>
        setMethods([
            ...draft.methods,
            {
                key: `new-${nextKey.current++}`,
                id: null,
                name: '',
                category: '',
                accountNumber: '',
                accountName: '',
                qrUrl: null,
                qr: null,
                removeQr: false,
            },
        ]);

    return (
        <div className="space-y-6">
            <Alert tone="warning" title="Important Notice:">
                Since you are using your own payment instructions, any issues or missing payments
                are your responsibility. Academe Portal is not liable for payments made outside the
                Academe Portal payment system.
            </Alert>

            <Field
                label="Payment Instructions"
                htmlFor="payment-instructions"
                required
                error={errors.instructions}
                help="Include bank account details, payment steps, or any instructions parents need to follow."
            >
                <Textarea
                    id="payment-instructions"
                    rows={6}
                    value={draft.instructions}
                    hasError={Boolean(errors.instructions)}
                    onChange={(event) => onChange({ ...draft, instructions: event.target.value })}
                />
            </Field>

            <div>
                <p className="text-foreground text-sm font-medium">
                    Payment Methods
                    <span className="text-destructive ms-0.5" aria-hidden="true">
                        *
                    </span>
                </p>
                <p
                    className={`mt-1.5 mb-3 text-xs ${errors.methods ? 'text-destructive' : 'text-muted-foreground'}`}
                >
                    {errors.methods ??
                        'Add one or more payment methods. Each method requires a name, a category, account number, and account name. QR code is optional.'}
                </p>

                <div className="space-y-3">
                    {draft.methods.map((method, index) => (
                        <PaymentMethodFields
                            key={method.key}
                            method={method}
                            categories={categories}
                            errors={methodErrors(errors, index)}
                            onChange={(changed) =>
                                setMethods(
                                    draft.methods.map((row) =>
                                        row.key === changed.key ? changed : row,
                                    ),
                                )
                            }
                            onDelete={() =>
                                setMethods(draft.methods.filter((row) => row.key !== method.key))
                            }
                        />
                    ))}
                </div>

                <div className="mt-3">
                    <Button type="button" variant="ghost-primary" onClick={add}>
                        <PlusIcon />
                        Add Payment Method
                    </Button>
                </div>
            </div>

            <Field
                label="Payment Notification Recipients"
                htmlFor="payment-recipients"
                required
                error={errors.recipients}
                help="Notifications will be sent here when a payment is submitted for validation."
            >
                <Input
                    id="payment-recipients"
                    value={draft.recipients}
                    placeholder="cashier@school.edu.ph, registrar@school.edu.ph"
                    hasError={Boolean(errors.recipients)}
                    onChange={(event) => onChange({ ...draft, recipients: event.target.value })}
                />
            </Field>
        </div>
    );
}

/** The complaints about one payment method, keyed by its own field names. */
function methodErrors(errors: Record<string, string>, index: number): Record<string, string> {
    const prefix = `methods.${index}.`;

    return Object.fromEntries(
        Object.entries(errors)
            .filter(([field]) => field.startsWith(prefix))
            .map(([field, message]) => [field.slice(prefix.length), message]),
    );
}
