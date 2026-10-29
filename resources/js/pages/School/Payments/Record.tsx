import { Head, Link, useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Breadcrumb, Card, formatPeso, openOverlay } from '@/components/ui';
import { SchoolShell } from '../SchoolShell';
import { OwedItems } from './OwedItems';
import { PaymentForm, type PaymentDetails } from './PaymentForm';
import { PaymentsMade } from './PaymentsMade';
import {
    fillOldestFirst,
    type LineDraft,
    type OpenItem,
    type PaymentCategoryOption,
    type PaymentRow,
} from './types';
import { VOID_PAYMENT_MODAL, VoidPaymentModal } from './VoidPaymentModal';

interface RecordProps {
    student: { name: string; number: string | null; url: string | null };
    items: OpenItem[];
    categories: PaymentCategoryOption[];
    today: string;
    payments: PaymentRow[];
    saveUrl: string;
    collectUrl: string;
    logoutUrl: string;
}

/**
 * One student at the counter: what they owe, oldest first, and the money
 * the family handed over. The total received fills the oldest items first;
 * the cashier can change that before saving. Their payments so far sit
 * under it, where a mistake can be voided.
 */
export default function Record(props: RecordProps) {
    const [lines, setLines] = useState<LineDraft[]>(() => fillOldestFirst(props.items, 0));
    const [voiding, setVoiding] = useState<PaymentRow | null>(null);
    const form = useForm<PaymentDetails>({
        payment_category_id: String(props.categories[0]?.id ?? ''),
        or_number: '',
        reference_number: '',
        paid_on: props.today,
        amount: null,
    });

    /*
     * Once a payment is saved the items come back changed: start the next
     * one afresh. Keyed on what is owed rather than the list itself, so a
     * refused save, which sends the same items back, keeps the cashier's split.
     */
    const owing = props.items.map((item) => `${item.id}:${item.left}`).join(',');
    // eslint-disable-next-line react-hooks/exhaustive-deps
    useEffect(() => setLines(fillOldestFirst(props.items, 0)), [owing]);

    const ticked = lines.filter((line) => line.ticked && line.amount > 0);
    const allocated = ticked.reduce((sum, line) => sum + line.amount, 0);
    const owed = props.items.reduce((sum, item) => sum + item.left, 0);
    const errors = form.errors as Record<string, string>;

    const change = (changes: Partial<PaymentDetails>) => {
        form.setData({ ...form.data, ...changes });

        if (changes.amount !== undefined) {
            setLines(fillOldestFirst(props.items, changes.amount ?? 0));
        }
    };

    const save = () => {
        form.transform((data) => ({
            ...data,
            lines: ticked.map((line) => ({ installment_id: line.id, amount: line.amount })),
        }));
        form.post(props.saveUrl, { preserveScroll: true, onSuccess: () => form.reset() });
    };

    const startVoid = (payment: PaymentRow) => {
        setVoiding(payment);
        openOverlay(VOID_PAYMENT_MODAL);
    };

    return (
        <SchoolShell logoutUrl={props.logoutUrl}>
            <Head title={`Collect payment: ${props.student.name}`} />

            <Breadcrumb crumbs={[{ label: 'Collect payment', href: props.collectUrl }, { label: props.student.name }]} />

            <h1 className="text-foreground mt-4 text-xl font-semibold">{props.student.name}</h1>
            <p className="text-muted-foreground mt-1 text-sm tabular-nums">
                {props.student.number ?? 'No student number yet'} &middot;{' '}
                {owed > 0 ? `Owes ${formatPeso(owed)} in all` : 'Nothing owed'}
                {props.student.url && (
                    <>
                        {' '}&middot;{' '}
                        <Link href={props.student.url} className="text-primary hover:underline">
                            Student page
                        </Link>
                    </>
                )}
            </p>

            <div className="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
                <div className="space-y-6">
                    {props.items.length > 0 ? (
                        <OwedItems
                            items={props.items}
                            lines={lines}
                            onChange={setLines}
                            errorFor={(id) => errors[`lines.${ticked.findIndex((line) => line.id === id)}.amount`]}
                        />
                    ) : (
                        <Card title="What is owed">
                            <p className="text-muted-foreground">Nothing is owed right now.</p>
                        </Card>
                    )}

                    <Card title="Payments made">
                        <PaymentsMade payments={props.payments} onVoid={startVoid} />
                    </Card>
                </div>

                {props.items.length > 0 && (
                    <div className="order-first lg:order-none">
                        <PaymentForm
                            details={form.data}
                            errors={errors}
                            categories={props.categories}
                            today={props.today}
                            allocated={allocated}
                            processing={form.processing}
                            onChange={change}
                            onSave={save}
                        />
                    </div>
                )}
            </div>

            <VoidPaymentModal payment={voiding} />
        </SchoolShell>
    );
}
