import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Breadcrumb, Button, Card, closeOverlay, formatPeso, openOverlay } from '@/components/ui';
import { SchoolShell } from '../SchoolShell';
import { OwedItems } from './OwedItems';
import { PaymentForm, type PaymentDetails } from './PaymentForm';
import { PAYMENT_HISTORY_MODAL, PaymentHistoryModal } from './PaymentHistoryModal';
import type { OpenItem, PaymentCategoryOption, PaymentRow, PlanYear } from './types';
import { useSplit } from './useSplit';
import { VOID_PAYMENT_MODAL, VoidPaymentModal } from './VoidPaymentModal';

interface RecordProps {
    student: { name: string; number: string | null; url: string | null };
    items: OpenItem[];
    plans: PlanYear[];
    categories: PaymentCategoryOption[];
    today: string;
    payments: PaymentRow[];
    saveUrl: string;
    collectUrl: string;
    logoutUrl: string;
}

/**
 * One student at the counter: what they owe, in plan order, and the money
 * the family handed over. Ticking what the family is paying works out the
 * total received; typing the total instead fills from the top. The cashier
 * can change any amount before saving. Their payments so far open from the
 * Payment history button, where a mistake can be voided.
 */
export default function Record(props: RecordProps) {
    const [voiding, setVoiding] = useState<PaymentRow | null>(null);
    const form = useForm<PaymentDetails>({
        payment_category_id: String(props.categories[0]?.id ?? ''),
        or_number: '',
        reference_number: '',
        paid_on: props.today,
        amount: null,
    });

    const split = useSplit(props.items, (total) => form.setData('amount', total > 0 ? total : null));

    const ticked = split.lines.filter((line) => line.ticked && line.amount > 0);
    const allocated = ticked.reduce((sum, line) => sum + line.amount, 0);
    const owed = props.items.reduce((sum, item) => sum + item.left, 0);
    const errors = form.errors as Record<string, string>;

    const change = (changes: Partial<PaymentDetails>) => {
        form.setData({ ...form.data, ...changes });

        if (changes.amount !== undefined) {
            split.fill(changes.amount ?? 0);
        }
    };

    const save = () => {
        form.transform((data) => ({
            ...data,
            lines: ticked.map((line) => ({ installment_id: line.id, amount: line.amount })),
        }));
        form.post(props.saveUrl, { preserveScroll: true, onSuccess: () => form.reset() });
    };

    // The history box closes first, so the void box is never stacked over it.
    const startVoid = (payment: PaymentRow) => {
        closeOverlay(PAYMENT_HISTORY_MODAL);
        setVoiding(payment);
        openOverlay(VOID_PAYMENT_MODAL);
    };

    return (
        <SchoolShell logoutUrl={props.logoutUrl}>
            <Head title={`Collect payment: ${props.student.name}`} />

            <Breadcrumb crumbs={[{ label: 'Collect payment', href: props.collectUrl }, { label: props.student.name }]} />

            <div className="mt-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 className="text-foreground text-xl font-semibold">{props.student.name}</h1>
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
                </div>

                <Button variant="secondary" data-hs-overlay={`#${PAYMENT_HISTORY_MODAL}`}>
                    Payment history
                </Button>
            </div>

            <div className="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
                <div className="space-y-6">
                    {props.items.length > 0 ? (
                        <OwedItems
                            plans={props.plans}
                            items={props.items}
                            lines={split.lines}
                            onChange={split.edit}
                            onTickTerm={split.tickTerm}
                            errorFor={(id) => errors[`lines.${ticked.findIndex((line) => line.id === id)}.amount`]}
                        />
                    ) : (
                        <Card>
                            <p className="text-muted-foreground">Nothing is owed right now.</p>
                        </Card>
                    )}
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

            <PaymentHistoryModal payments={props.payments} onVoid={startVoid} />
            <VoidPaymentModal payment={voiding} />
        </SchoolShell>
    );
}
