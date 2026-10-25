import { Card, Radio } from '@/components/ui';
import type { PaymentMode } from './paymentSettings';

/*
 * Word for word from the decisions document (Fees → Online payments).
 * Do not paraphrase: these are the agreed sentences.
 */
const CARDS: { mode: PaymentMode; title: string; description: string }[] = [
    {
        mode: 'academe_portal',
        title: 'Academe Portal Payment Page',
        description:
            'Use the built-in Academe Portal payment page. Parents/guardians can pay online via GCash, PayMaya, or debit/credit card.',
    },
    {
        mode: 'instructions',
        title: 'Create Payment Instructions',
        description:
            'Provide your own payment instructions and payment methods (e.g., bank transfer details, GCash, Maya).',
    },
];

/**
 * The two ways a school can take payment, as two cards to pick between,
 * the same way the setup wizard offers its starting points.
 */
export function PaymentModeChoice({
    mode,
    onChange,
}: {
    mode: PaymentMode;
    onChange: (mode: PaymentMode) => void;
}) {
    return (
        <fieldset>
            <legend className="text-foreground mb-3 text-sm font-medium">
                Select Payment Mode
            </legend>
            <div className="grid gap-3 md:grid-cols-2">
                {CARDS.map((card) => (
                    <Card key={card.mode}>
                        <Radio
                            id={`payment-mode-${card.mode}`}
                            name="payment-mode"
                            label={<span className="font-semibold">{card.title}</span>}
                            help={card.description}
                            checked={mode === card.mode}
                            onChange={() => onChange(card.mode)}
                        />
                    </Card>
                ))}
            </div>
        </fieldset>
    );
}
