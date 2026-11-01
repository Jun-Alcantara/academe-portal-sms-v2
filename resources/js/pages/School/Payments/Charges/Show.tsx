import { Head } from '@inertiajs/react';
import { useState } from 'react';
import { Breadcrumb, ButtonLink, Card, closeOverlay, openOverlay } from '@/components/ui';
import { SchoolShell } from '../../SchoolShell';
import { StudentIcon } from '../paymentIcons';
import type { PaymentRow } from '../types';
import { VOID_PAYMENT_MODAL, VoidPaymentModal } from '../VoidPaymentModal';
import { AddChargeForm } from './AddChargeForm';
import { ExtraChargeList } from './ExtraChargeList';
import { REMOVE_CHARGE_MODAL, RemoveChargeModal } from './RemoveChargeModal';
import type { ChargeItem, ChargeYear, ExtraChargeRow } from './types';

interface ShowProps {
    /** The url is the student's own page, for staff who may open it. */
    student: { name: string; number: string | null; url: string | null };
    /** The years the student is Enrolled in that still take changes, latest first. */
    years: ChargeYear[];
    /** The fee items in use, A to Z. */
    feeItems: ChargeItem[];
    charges: ExtraChargeRow[];
    today: string;
    saveUrl: string;
    searchUrl: string;
    logoutUrl: string;
}

/**
 * One student's extra charges: a form to add one, and every one they have
 * had, where a charge added by mistake can be removed. A charge that has
 * been paid towards lists its payments instead, to be voided first.
 */
export default function Show(props: ShowProps) {
    // Held by id, so the box reads the charge as it stands after a void reloads the page.
    const [removingId, setRemovingId] = useState<number | null>(null);
    const [voiding, setVoiding] = useState<PaymentRow | null>(null);
    const removing = props.charges.find((charge) => charge.id === removingId) ?? null;

    const startRemove = (charge: ExtraChargeRow) => {
        setRemovingId(charge.id);
        openOverlay(REMOVE_CHARGE_MODAL);
    };

    // The remove box closes first, so the void box is never stacked over it.
    const startVoid = (payment: PaymentRow) => {
        closeOverlay(REMOVE_CHARGE_MODAL);
        setVoiding(payment);
        openOverlay(VOID_PAYMENT_MODAL);
    };

    return (
        <SchoolShell logoutUrl={props.logoutUrl}>
            <Head title={`Extra charges: ${props.student.name}`} />

            <Breadcrumb
                crumbs={[
                    { label: 'Single student charge', href: props.searchUrl },
                    { label: props.student.name },
                ]}
            />

            <div className="mt-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 className="text-foreground text-xl font-semibold">{props.student.name}</h1>
                    <p className="text-muted-foreground mt-1 text-sm tabular-nums">
                        {props.student.number ?? 'No student number yet'}
                    </p>
                </div>
                {props.student.url && (
                    <ButtonLink href={props.student.url} variant="ghost">
                        <StudentIcon />
                        Student page
                    </ButtonLink>
                )}
            </div>

            <div className="mt-6 grid items-start gap-6 lg:grid-cols-[22rem_minmax(0,1fr)]">
                {props.years.length > 0 ? (
                    <AddChargeForm
                        years={props.years}
                        feeItems={props.feeItems}
                        today={props.today}
                        saveUrl={props.saveUrl}
                    />
                ) : (
                    <Card>
                        <p className="text-muted-foreground">
                            {props.student.name} isn&rsquo;t enrolled in an open school year, so no
                            charge can be added.
                        </p>
                    </Card>
                )}

                <ExtraChargeList charges={props.charges} onRemove={startRemove} />
            </div>

            <RemoveChargeModal charge={removing} onVoid={startVoid} />
            <VoidPaymentModal payment={voiding} />
        </SchoolShell>
    );
}
