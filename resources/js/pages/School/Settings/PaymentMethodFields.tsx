import { Button, Field, ImagePicker, ImageUpload, Input, Select } from '@/components/ui';
import type { PaymentMethodRow } from './paymentSettings';

/**
 * One place a family can send money: its name, the payment category it
 * belongs to, the account, and an optional QR code. The cashier records
 * payments through it too, counted under its category.
 */
export function PaymentMethodFields({
    method,
    categories,
    errors,
    onChange,
    onDelete,
}: {
    method: PaymentMethodRow;
    categories: { value: string; label: string }[];
    /** This method's complaints, keyed by field. */
    errors: Record<string, string>;
    onChange: (method: PaymentMethodRow) => void;
    onDelete: () => void;
}) {
    const id = `payment-method-${method.key}`;
    const set = (changes: Partial<PaymentMethodRow>) => onChange({ ...method, ...changes });

    return (
        <div className="ring-card-line space-y-4 rounded-xl p-4 ring-1">
            <div className="grid gap-4 sm:grid-cols-2">
                <Field
                    label="Payment Method Name"
                    htmlFor={`${id}-name`}
                    required
                    error={errors.name}
                >
                    <Input
                        id={`${id}-name`}
                        value={method.name}
                        placeholder="GCash, Maya, BDO, BPI"
                        hasError={Boolean(errors.name)}
                        onChange={(event) => set({ name: event.target.value })}
                    />
                </Field>

                <Field label="Category" htmlFor={`${id}-category`} required error={errors.category}>
                    <Select
                        id={`${id}-category`}
                        value={method.category}
                        placeholder="Pick a category"
                        options={categories}
                        hasError={Boolean(errors.category)}
                        onChange={(event) => set({ category: event.target.value })}
                    />
                </Field>

                <Field
                    label="Account Number"
                    htmlFor={`${id}-number`}
                    required
                    error={errors.account_number}
                >
                    <Input
                        id={`${id}-number`}
                        value={method.accountNumber}
                        placeholder="09171234567"
                        hasError={Boolean(errors.account_number)}
                        onChange={(event) => set({ accountNumber: event.target.value })}
                    />
                </Field>

                <Field
                    label="Account Name"
                    htmlFor={`${id}-account-name`}
                    required
                    error={errors.account_name}
                >
                    <Input
                        id={`${id}-account-name`}
                        value={method.accountName}
                        placeholder="Juan Dela Cruz"
                        hasError={Boolean(errors.account_name)}
                        onChange={(event) => set({ accountName: event.target.value })}
                    />
                </Field>
            </div>

            <Field
                label="QR Code"
                htmlFor={`${id}-qr`}
                error={errors.qr}
                help="Optional. PNG or JPG, 3MB at most."
            >
                {method.qrUrl !== null && !method.removeQr ? (
                    <div className="space-y-2">
                        <ImagePicker
                            id={`${id}-qr`}
                            currentUrl={method.qrUrl}
                            label={`${method.name || 'Payment method'} QR code`}
                            hasError={Boolean(errors.qr)}
                            onChange={(qr) => set({ qr })}
                        />
                        <Button
                            type="button"
                            variant="ghost-destructive"
                            size="sm"
                            onClick={() => set({ qr: null, removeQr: true })}
                        >
                            Remove the QR code
                        </Button>
                    </div>
                ) : (
                    <ImageUpload
                        id={`${id}-qr`}
                        file={method.qr}
                        label={`${method.name || 'Payment method'} QR code`}
                        hasError={Boolean(errors.qr)}
                        onChange={(qr) => set({ qr })}
                    />
                )}
            </Field>

            <div className="flex justify-end">
                <Button type="button" variant="ghost-destructive" size="sm" onClick={onDelete}>
                    Delete
                </Button>
            </div>
        </div>
    );
}
