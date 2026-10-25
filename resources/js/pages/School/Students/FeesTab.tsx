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
                <section key={record.id}>
                    <h2 className="text-foreground mb-4 text-base font-semibold">
                        {record.schoolYear}
                        {record.paymentStatus && (
                            <span className="text-muted-foreground font-normal">
                                {' '}
                                &middot; {record.paymentStatus}
                            </span>
                        )}
                    </h2>

                    {record.isEnrolled ? (
                        <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
                            <div className="space-y-6">
                                <FeesCard charges={record.charges} />
                                <PaymentsCard payments={record.payments} />
                            </div>
                            <DiscountsCard record={record} canGive={canGiveDiscounts} />
                        </div>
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
