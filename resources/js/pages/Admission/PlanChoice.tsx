import { Card, PriceCards, type PriceGridColumn, type PriceGridRow } from '@/components/ui';
import { sizedItems, sizeOf } from './SizeChoice';
import type { GradeLevelFees, OfferedGradeLevel, OfferedPlan } from './types';

/**
 * The grade level's schedule of fees, with its plans side by side to choose
 * from. The same cards staff see with "See what it looks like", so what a
 * family is shown is what the school set.
 *
 * Only the plans complete for this grade level are columns. Anything sold
 * in sizes is priced on the sizes the parent picked above, so the plans
 * wait until every size is picked, and then each shows one exact price.
 */
export function PlanChoice({
    gradeLevel,
    plans,
    fees,
    sizes,
    selected,
    error,
    onPick,
}: {
    gradeLevel: OfferedGradeLevel | undefined;
    plans: OfferedPlan[];
    fees: GradeLevelFees | undefined;
    /** By fee item id: the size picked for each thing sold in sizes. */
    sizes: Record<string, number>;
    selected: number | null;
    error?: string;
    onPick: (planId: number) => void;
}) {
    if (gradeLevel === undefined) {
        return (
            <Card title="Payment plan">
                {error && <p className="text-destructive mb-2 text-sm">{error}</p>}
                <p className="text-muted-foreground text-sm">
                    Choose the school year and grade level first, and the ways of paying for it are
                    shown here.
                </p>
            </Card>
        );
    }

    const sized = sizedItems(fees);

    if (sized.some((item) => sizeOf(item, sizes) === undefined)) {
        return (
            <Card title="Payment plan">
                {error && <p className="text-destructive mb-2 text-sm">{error}</p>}
                <p className="text-muted-foreground text-sm">
                    Choose the sizes above first, and the ways of paying are shown here with their
                    prices.
                </p>
            </Card>
        );
    }

    // By thing sold in sizes: the row of the size picked, which is what the cards price.
    const chosen = Object.fromEntries(
        sized.map((item) => [
            item.feeItemId,
            item.sizes.find((size) => size.optionId === sizeOf(item, sizes))?.key ?? '',
        ]),
    );

    const columns: PriceGridColumn[] = plans
        .filter((plan) => gradeLevel.planIds.includes(plan.id))
        .map((plan) => ({
            key: String(plan.id),
            label: plan.name,
            payments: plan.payments.map((payment) => ({
                key: String(payment.id),
                label: payment.name,
                dueOn: payment.dueOn,
            })),
        }));

    const rows: PriceGridRow[] = (fees?.rows ?? []).map((row) => ({
        key: row.key,
        label: row.label,
        option: row.option ?? undefined,
        groupKey: row.groupKey,
        splitAcrossPayments: row.splitAcrossPayments,
    }));

    return (
        <Card
            title="Payment plan"
            description={`What ${gradeLevel.name} costs on each way of paying. Choose one.`}
        >
            {error && <p className="text-destructive mb-3 text-sm">{error}</p>}

            <PriceCards
                rows={rows}
                columns={columns}
                priceAt={(rowKey, columnKey) => fees?.prices[rowKey]?.[columnKey] ?? null}
                chosen={sized.length > 0 ? chosen : undefined}
                pick={{
                    selected: selected === null ? null : String(selected),
                    onPick: (columnKey) => onPick(Number(columnKey)),
                }}
            />

            {sized.some((item) => item.sizes.length > 1) && (
                <p className="text-muted-foreground mt-3 text-xs">
                    Prices are for the sizes you picked. The price may change if a size is changed
                    at enrollment.
                </p>
            )}
        </Card>
    );
}
