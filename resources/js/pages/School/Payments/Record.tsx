import { Head, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Breadcrumb, Card, closeOverlay, formatPeso, openOverlay } from '@/components/ui';
import { SchoolShell } from '../SchoolShell';
import { CONFIRM_PAYMENT_MODAL, ConfirmPaymentModal } from './ConfirmPaymentModal';
import { OwedItems } from './OwedItems';
import { PaymentForm, type PaymentDetails } from './PaymentForm';
import { PAYMENT_HISTORY_MODAL, PaymentHistoryModal } from './PaymentHistoryModal';
import type { OpenItem, PaymentCategoryOption, PaymentRow, PlanYear } from './types';
import { StudentHeader } from './StudentHeader';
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
 * can change any amount before saving, and reads it all back in a confirm
 * box first. Their payments so far open from the Payment history button,
 * where a mistake can be voided.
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

    const labels = new Map(props.items.map((item) => [item.id, item.label]));
    const category = props.categories.find((option) => String(option.id) === form.data.payment_category_id);

    // The box closes either way: on a refusal, so the messages on the form can be read.
    const confirm = () => {
        form.transform((data) => ({
            ...data,
            lines: ticked.map((line) => ({ installment_id: line.id, amount: line.amount })),
        }));
        form.post(props.saveUrl, {
            preserveScroll: true,
            onSuccess: () => form.reset(),
            onFinish: () => closeOverlay(CONFIRM_PAYMENT_MODAL),
        });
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

            <StudentHeader student={props.student} plan={props.plans.at(-1)?.title ?? null} />

            <div className="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
                <div className="space-y-6">
                    {props.items.length > 0 ? (
                        <OwedItems
                            plans={props.plans}
                            items={props.items}
                            balance={owed}
                            lines={split.lines}
                            onChange={split.edit}
                            onTick={split.tickItems}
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
                            onSave={() => openOverlay(CONFIRM_PAYMENT_MODAL)}
                        />
                    </div>
                )}
            </div>

            <ConfirmPaymentModal
                amount={form.data.amount ?? 0}
                category={category?.name ?? ''}
                lines={ticked.map((line) => ({
                    key: line.id,
                    label: labels.get(line.id),
                    amount: formatPeso(line.amount),
                }))}
                processing={form.processing}
                onConfirm={confirm}
            />
            <PaymentHistoryModal payments={props.payments} onVoid={startVoid} />
            <VoidPaymentModal payment={voiding} />
        </SchoolShell>
    );
}
