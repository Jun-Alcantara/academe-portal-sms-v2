import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { DateInput, FilterBar, Select, Table, openOverlay } from '@/components/ui';
import { SchoolShell } from '../SchoolShell';
import { CollectionTotals, type Totals } from './CollectionTotals';
import { paymentColumns } from './paymentColumns';
import type { PaymentRow } from './types';
import { VOID_PAYMENT_MODAL, VoidPaymentModal } from './VoidPaymentModal';

interface Filters {
    from: string;
    to: string;
    recordedBy: string;
}

interface IndexProps {
    filters: Filters;
    payments: PaymentRow[];
    totals: Totals;
    recorders: { value: string; label: string }[];
    listUrl: string;
    logoutUrl: string;
}

/**
 * Every payment in a date range, today unless asked otherwise, with what
 * came in for each category. Filtered to one cashier, it is what their
 * drawer should hold.
 */
export default function Index({ filters, payments, totals, recorders, listUrl, logoutUrl }: IndexProps) {
    const [voiding, setVoiding] = useState<PaymentRow | null>(null);

    const visit = (changes: Partial<Filters>) => {
        const wanted = { ...filters, ...changes };

        router.get(
            listUrl,
            {
                from: wanted.from,
                to: wanted.to,
                ...(wanted.recordedBy ? { recorded_by: wanted.recordedBy } : {}),
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    const startVoid = (payment: PaymentRow) => {
        setVoiding(payment);
        openOverlay(VOID_PAYMENT_MODAL);
    };

    return (
        <SchoolShell logoutUrl={logoutUrl}>
            <Head title="Payments" />

            <h1 className="text-foreground text-xl font-semibold">Payments</h1>
            <p className="text-muted-foreground mt-1 text-sm">
                Every payment recorded in the dates you pick, with what came in for each category.
            </p>

            <div className="mt-6 space-y-6">
                <div className="max-w-md">
                    <CollectionTotals totals={totals} />
                </div>

                <Table
                    toolbar={
                        <FilterBar>
                            <div className="w-44">
                                <DateInput aria-label="From" value={filters.from} onChange={(event) => visit({ from: event.target.value })} />
                            </div>
                            <span className="text-muted-foreground text-sm">to</span>
                            <div className="w-44">
                                <DateInput aria-label="To" value={filters.to} onChange={(event) => visit({ to: event.target.value })} />
                            </div>
                            <div className="w-48">
                                <Select
                                    aria-label="Recorded by"
                                    value={filters.recordedBy}
                                    options={[{ value: '', label: 'Everyone' }, ...recorders]}
                                    onChange={(event) => visit({ recordedBy: event.target.value })}
                                />
                            </div>
                        </FilterBar>
                    }
                    columns={paymentColumns(startVoid)}
                    rows={payments}
                    rowKey={(row) => String(row.id)}
                    empty="No payments in these dates."
                />
            </div>

            <VoidPaymentModal payment={voiding} />
        </SchoolShell>
    );
}
