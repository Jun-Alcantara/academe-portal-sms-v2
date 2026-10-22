import { Alert, PriceCards, type PriceGridColumn, type PriceGridRow } from '@/components/ui';

/**
 * The price list an archived grade level already had in this year, to be
 * read and nothing else.
 *
 * The level is no longer taught, so nothing new can be priced for it and
 * nothing here can be edited or copied. What it was charged stays exactly
 * as it was, for the year it belongs to.
 */
export function ArchivedPriceList({
    levelName,
    rows,
    columns,
    priceAt,
}: {
    levelName: string;
    rows: PriceGridRow[];
    columns: PriceGridColumn[];
    priceAt: (rowKey: string, planId: number) => number | null;
}) {
    return (
        <div className="space-y-3">
            <Alert tone="info" title={`${levelName} is archived`}>
                This is the price list it had in this school year. It can be read here, but not
                changed.
            </Alert>

            <PriceCards
                rows={rows}
                columns={columns}
                priceAt={(rowKey, planKey) => priceAt(rowKey, Number(planKey))}
                empty={`${levelName} pays for nothing in this school year.`}
            />
        </div>
    );
}
