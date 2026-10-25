import { CardSection } from '@/components/ui';
import { DiscountsSection } from './DiscountsSection';
import { FeesList } from './FeesList';
import { PaymentsList } from './PaymentsList';
import type { YearRecord } from './types';

/**
 * What the student owes each school year, when it falls due, and the
 * discounts that brought it down, as parts of one card. Nothing to show
 * until they are enrolled.
 */
export function FeesTab({
    years,
    canGiveDiscounts,
}: {
    years: YearRecord[];
    canGiveDiscounts: boolean;
}) {
    return (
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
