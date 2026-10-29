import { ButtonLink, CardSection } from '@/components/ui';
import { PaymentsMade } from '../Payments/PaymentsMade';
import type { PaymentRow } from '../Payments/types';
import { DiscountsSection } from './DiscountsSection';
import { FeesList } from './FeesList';
import { PaymentsList } from './PaymentsList';
import type { YearRecord } from './types';

/**
 * What the student owes each school year, when it falls due and what has
 * been paid on it, the discounts that brought it down, and every payment
 * made, as parts of one card. Nothing to show until they are enrolled.
 *
 * Payments belong to the student rather than to one year, because one
 * payment can clear last year's balance and this year's first installment,
 * so they come first, once.
 */
export function FeesTab({
    years,
    canGiveDiscounts,
    payments,
    recordPaymentUrl,
    onVoid,
}: {
    years: YearRecord[];
    canGiveDiscounts: boolean;
    payments: PaymentRow[];
    /** The cashier's screen for this student, for someone who can record payments. */
    recordPaymentUrl: string | null;
    onVoid: (payment: PaymentRow) => void;
}) {
    return (
        <div className="space-y-8">
            {(payments.length > 0 || recordPaymentUrl) && (
                <CardSection
                    title="Payments made"
                    aside={
                        recordPaymentUrl && (
                            <ButtonLink href={recordPaymentUrl} size="sm">
                                Record payment
                            </ButtonLink>
                        )
                    }
                >
                    <PaymentsMade payments={payments} onVoid={onVoid} />
                </CardSection>
            )}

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
                                title="Fees"
                                aside={[record.plan, record.paymentStatus]
                                    .filter(Boolean)
                                    .join(' · ')}
                            >
                                <FeesList charges={record.charges} />
                            </CardSection>
                            <CardSection title="When it falls due">
                                <PaymentsList payments={record.payments} />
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
    );
}
