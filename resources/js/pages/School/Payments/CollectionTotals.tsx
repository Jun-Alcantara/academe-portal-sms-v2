import { AmountList, Card, formatPeso } from '@/components/ui';

export interface Totals {
    byCategory: { name: string; count: number; amount: number }[];
    overall: number;
    count: number;
}

/**
 * What came in, for each payment category and all together: the figures a
 * cashier counts the drawer against. Voided payments took nothing in, so
 * they are not here.
 */
export function CollectionTotals({ totals }: { totals: Totals }) {
    return (
        <Card title="Collected" description="Voided payments are left out.">
            <AmountList
                lines={totals.byCategory.map((category) => ({
                    key: category.name,
                    label: category.name,
                    note: category.count === 1 ? '1 payment' : `${category.count} payments`,
                    amount: formatPeso(category.amount),
                }))}
                total={{ label: 'Total', amount: formatPeso(totals.overall) }}
                empty="Nothing collected in these dates."
            />
        </Card>
    );
}
