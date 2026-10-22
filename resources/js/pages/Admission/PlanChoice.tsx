import { Card, PriceCards, type PriceGridColumn, type PriceGridRow } from '@/components/ui';
import type { GradeLevelFees, OfferedGradeLevel, OfferedPlan } from './types';

/**
 * The grade level's schedule of fees, with its plans side by side to choose
 * from. The same cards staff see with "See what it looks like", so what a
 * family is shown is what the school set.
 *
 * Only the plans complete for this grade level are columns.
 */
export function PlanChoice({
    gradeLevel,
    plans,
    fees,
    selected,
    error,
    onPick,
}: {
    gradeLevel: OfferedGradeLevel | undefined;
    plans: OfferedPlan[];
    fees: GradeLevelFees | undefined;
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
                pick={{
                    selected: selected === null ? null : String(selected),
                    onPick: (columnKey) => onPick(Number(columnKey)),
                }}
            />
        </Card>
    );
}
