import { Card, CardSection } from '@/components/ui';
import type { PaymentRow, PlanYear } from '../Payments/types';
import { DiscountsSection } from './DiscountsSection';
import { ExtraChargesSection } from './ExtraChargesSection';
import { PaymentsHistoryCard } from './PaymentsHistoryCard';
import { PaymentTerms } from './PaymentTerms';
import type { YearRecord } from './types';

/**
 * Two cards side by side. On the left, each school year's payment terms,
 * when each falls due and what has been paid on it, the extra charges added
 * during the year, and the discounts that brought it down; nothing to show
 * until they are enrolled. On the right, every payment made. Recording a
 * payment and the full payment history are buttons on the tab row.
 *
 * Payments belong to the student rather than to one year, because one
 * payment can clear last year's balance and this year's first installment,
 * so they sit in a card of their own, once.
 *
 * On a phone the payments follow the fees.
 */
export function FeesTab({
    years,
    canGiveDiscounts,
    payments,
    plans,
}: {
    years: YearRecord[];
    canGiveDiscounts: boolean;
    payments: PaymentRow[];
    /** Each year's plan, payment by payment, keyed by the year's id. */
    plans: PlanYear[];
}) {
    return (
        <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <Card>
                <div className="space-y-8">
                    {years.map((record) => (
                        <div key={record.id} className="space-y-5">
                            {years.length > 1 && (
                                <p className="text-muted-foreground text-xs font-semibold tracking-wide uppercase">
                                    {record.schoolYear}
                                </p>
                            )}

                            {record.isEnrolled ? (
                                <>
                                    <CardSection
                                        title="Payment Terms"
                                        aside={[record.plan, record.paymentStatus]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    >
                                        <PaymentTerms
                                            plan={plans.find((plan) => plan.key === String(record.id))}
                                        />
                                    </CardSection>
                                    <CardSection title="Extra charges">
                                        <ExtraChargesSection record={record} />
                                    </CardSection>
                                    <CardSection title="Discounts">
                                        <DiscountsSection record={record} canGive={canGiveDiscounts} />
                                    </CardSection>
                                </>
                            ) : (
                                <p className="text-muted-foreground text-sm">
                                    Fees are worked out when the student is enrolled, from the schedule of
                                    fees for {record.gradeLevel} and the payment plan chosen.
                                </p>
                            )}
                        </div>
                    ))}
                </div>
            </Card>

            <PaymentsHistoryCard payments={payments} />
        </div>
    );
}
