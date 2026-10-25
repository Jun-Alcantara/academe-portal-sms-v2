import { ActivityList, Card } from '@/components/ui';
import { DiscountsCard } from './DiscountsCard';
import { FeesCard } from './FeesCard';
import { PaymentsCard } from './PaymentsCard';
import { PlacementCard } from './PlacementCard';
import type { YearRecord } from './types';

/**
 * One school year of the student. Fees and when they fall due on the wide
 * side once enrolled; where they are placed, their discounts and the
 * history beside it.
 */
export function YearPanel({
    record,
    studentName,
    canGiveDiscounts,
}: {
    record: YearRecord;
    studentName: string;
    canGiveDiscounts: boolean;
}) {
    return (
        <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
            {/* First on a phone, where the status and the next step matter more than the figures. */}
            <div className="space-y-6 lg:order-2">
                <PlacementCard record={record} studentName={studentName} />
                {record.isEnrolled && <DiscountsCard record={record} canGive={canGiveDiscounts} />}
                <Card title="History">
                    <ActivityList items={record.history} />
                </Card>
            </div>
            <div className="space-y-6 lg:order-1">
                {record.isEnrolled ? (
                    <>
                        <FeesCard charges={record.charges} />
                        <PaymentsCard payments={record.payments} />
                    </>
                ) : (
                    <Card title="Fees">
                        <p className="text-muted-foreground text-sm">
                            Fees are worked out when the student is enrolled, from the schedule of
                            fees for {record.gradeLevel} and the payment plan you choose.
                        </p>
                    </Card>
                )}
            </div>
        </div>
    );
}
