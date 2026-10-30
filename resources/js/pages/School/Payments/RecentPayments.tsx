import { Link } from '@inertiajs/react';
import { Badge, Card, formatPeso } from '@/components/ui';
import type { PaymentRow } from './types';

/** A payment the person at the counter recorded, with the way back to its student. */
export type RecentPayment = PaymentRow & { url: string };

/**
 * The latest payments the person at the counter recorded themself, newest
 * first, so they can check what they just did or go back to a student. A
 * voided one stays, struck through.
 */
export function RecentPayments({ payments }: { payments: RecentPayment[] }) {
    return (
        <Card title="Your recent payments">
            {payments.length === 0 ? (
                <p className="text-muted-foreground text-sm">You have not recorded a payment yet.</p>
            ) : (
                <ul className="divide-card-divider -my-2 divide-y">
                    {payments.map((payment) => (
                        <li key={payment.id}>
                            <Link
                                href={payment.url}
                                className="hover:bg-muted-hover -mx-2 flex items-start justify-between gap-4 rounded-lg px-2 py-2.5"
                            >
                                <span className="min-w-0">
                                    <span className="text-foreground block text-sm font-medium">
                                        {payment.student}
                                    </span>
                                    <span className="text-muted-foreground block text-xs">
                                        Invoice no. {payment.orNumber} &middot; {payment.category}
                                    </span>
                                </span>
                                <span className="shrink-0 text-end">
                                    <span className="flex items-center justify-end gap-2 text-sm">
                                        {payment.voided && <Badge tone="error">Voided</Badge>}
                                        <span
                                            className={`tabular-nums ${payment.voided ? 'text-muted-foreground line-through' : 'text-foreground'}`}
                                        >
                                            {formatPeso(payment.amount)}
                                        </span>
                                    </span>
                                    <span className="text-muted-foreground-2 block text-xs">
                                        {payment.recordedAt}
                                    </span>
                                </span>
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
        </Card>
    );
}
