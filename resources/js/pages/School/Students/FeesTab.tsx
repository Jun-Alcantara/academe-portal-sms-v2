import { Card } from '@/components/ui';
import { DiscountsCard } from './DiscountsCard';
import { FeesCard } from './FeesCard';
import { PaymentsCard } from './PaymentsCard';
import type { YearRecord } from './types';

/**
 * What the student owes each school year, when it falls due, and the
 * discounts that brought it down. Nothing to show until they are enrolled.
 */
export function FeesTab({
    years,
    canGiveDiscounts,
}: {
    years: YearRecord[];
    canGiveDiscounts: boolean;
}) {
    return (
        <div className="space-y-10">
            {years.map((record) => (
                <section key={record.id} className="space-y-6">
                    <h2 className="text-foreground text-base font-semibold">
                        {record.schoolYear}
                        <span className="text-muted-foreground font-normal">
                            {[record.plan, record.paymentStatus]
                                .filter(Boolean)
                                .map((part) => ` · ${part}`)
                                .join('')}
                        </span>
                    </h2>

                    {record.isEnrolled ? (
                        <>
                            <FeesCard charges={record.charges} />
                            <PaymentsCard payments={record.payments} />
                            <DiscountsCard record={record} canGive={canGiveDiscounts} />
                        </>
                    ) : (
                        <Card title="Fees">
                            <p className="text-muted-foreground text-sm">
                                Fees are worked out when the student is enrolled, from the schedule
                                of fees for {record.gradeLevel} and the payment plan chosen.
                            </p>
                        </Card>
                    )}
                </section>
            ))}
        </div>
    );
}
