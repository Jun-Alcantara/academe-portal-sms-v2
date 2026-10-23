import { Badge } from './Alert';
import { Button } from './Button';
import { formatPeso } from './MoneyInput';
import { PlanSchedule, PriceLines } from './PriceCardSections';
import {
    columnTotal,
    isRange,
    paymentCount,
    perPaymentTotal,
    spreadRows,
    upfrontRows,
    type PriceGridColumn,
    type PriceGridRow,
    type PriceTotal,
} from './priceTable';

/**
 * Choosing one way of paying, where the cards are offered as a choice
 * rather than shown for reading, as on the admission form.
 */
export interface PlanPick {
    /** The column chosen, or null while none is. */
    selected: string | null;
    onPick: (columnKey: string) => void;
}

/** One way of paying: what it comes to, what it covers, and when. */
export function PlanColumn({
    column,
    rows,
    priceAt,
    choicesFor,
    onChoose,
    pick,
}: {
    column: PriceGridColumn;
    rows: PriceGridRow[];
    priceAt: (rowKey: string) => number | null;
    choicesFor: (row: PriceGridRow) => { value: string; label: string }[] | null;
    onChoose: (groupKey: string, rowKey: string) => void;
    pick?: PlanPick;
}) {
    const payments = paymentCount(column);
    const total = columnTotal(rows, priceAt);
    const each = perPaymentTotal(rows, priceAt, payments);

    const upfront = upfrontRows(rows).filter((row) => priceAt(row.key) !== null);
    const spread = spreadRows(rows).filter((row) => priceAt(row.key) !== null);
    const notCharged = rows.length - upfront.length - spread.length;
    const chosen = pick?.selected === column.key;

    return (
        <div className={`flex flex-col ${chosen ? 'bg-primary/5' : 'bg-card'}`}>
            {/*
             * The heads are a band of their own so the eye can run across
             * the prices without the lists getting in the way, and every
             * one is the same height, badge or no badge, so that band is a
             * straight line rather than a ragged one.
             */}
            <div
                className={`border-card-divider flex flex-col justify-center border-b px-5 ${pick ? 'h-40' : 'h-28'}`}
            >
                <div className="flex flex-wrap items-center gap-2">
                    <h4 className="text-foreground text-2xl font-semibold">{column.label}</h4>
                    {payments > 1 && <Badge tone="info">{payments} payments</Badge>}
                </div>

                <p className="mt-1.5 text-sm">
                    <span className="text-foreground font-semibold tabular-nums">
                        <Figures total={total} />
                    </span>
                    {each && (
                        <span className="text-muted-foreground">
                            {' '}
                            &middot; <Figures total={each} /> each
                        </span>
                    )}
                </p>

                {pick && (
                    <div className="mt-3">
                        <Button
                            type="button"
                            size="sm"
                            variant={chosen ? 'primary' : 'secondary'}
                            aria-pressed={chosen}
                            onClick={() => pick.onPick(column.key)}
                        >
                            {chosen ? 'Chosen' : 'Choose this plan'}
                        </Button>
                    </div>
                )}
            </div>

            <div className="flex grow flex-col gap-5 p-5">
                {/*
                 * What is wanted at enrollment is kept apart from what is
                 * spread. They fall at different times and one of them is
                 * the money a family has to find on the first day, which
                 * is the number they most want to know.
                 */}
                {upfront.length > 0 && (
                    <PriceLines
                        title="Paid at enrollment"
                        rows={upfront}
                        priceAt={priceAt}
                        scope={`upfront-${column.key}`}
                        choicesFor={choicesFor}
                        onChoose={onChoose}
                        withTotal
                    />
                )}

                <PriceLines
                    title={payments > 1 ? `Split across ${payments} payments` : 'Paid in full'}
                    rows={spread}
                    priceAt={priceAt}
                    scope={`spread-${column.key}`}
                    choicesFor={choicesFor}
                    onChoose={onChoose}
                    withTotal={upfront.length > 0}
                    empty="Nothing is spread on this plan."
                />

                {column.payments && payments > 1 && (
                    <PlanSchedule payments={column.payments} rows={spread} priceAt={priceAt} />
                )}

                {notCharged > 0 && (
                    <p className="text-muted-foreground text-xs">
                        {notCharged} other {notCharged === 1 ? 'charge is' : 'charges are'} not made
                        on this plan.
                    </p>
                )}
            </div>
        </div>
    );
}

/** One amount, or two where it depends on the size chosen. */
function Figures({ total }: { total: PriceTotal }) {
    if (!isRange(total)) {
        return <>{formatPeso(total.low)}</>;
    }

    return (
        <>
            {formatPeso(total.low)}
            <span className="whitespace-nowrap"> &ndash; {formatPeso(total.high)}</span>
        </>
    );
}
