export interface PriceGridRow {
    key: string;
    label: string;
    /**
     * The choice this row is for (such as "Medium"), shown in a column of its
     * own. Rows sharing a groupKey are one thing in several sizes, so
     * the name is written once and the choices distinguish them.
     */
    option?: string;
    /**
     * Rows carrying the same one are the same thing, and their name cell
     * is merged down the column. Left off, every row stands alone.
     */
    groupKey?: string;
    /** A second line under the label, such as a group or a note. */
    note?: string;
    /**
     * Whether this is spread across the plan's payments. A fee item paid
     * in full at enrollment is not, so no per-payment figure is worked
     * out for it and it stays out of the one under the total. Left off,
     * it is spread like everything else.
     */
    splitAcrossPayments?: boolean;
    /**
     * What an empty cell on this row shows instead of staying blank: a price
     * this row would take if the school wanted it. Greyed, like any
     * placeholder, and worth nothing until somebody types it.
     */
    placeholder?: string;
}

/** One payment of a plan, and when it falls due. */
export interface PriceGridPayment {
    key: string;
    label: string;
    /** Null where nobody has said when it falls yet. */
    dueOn: string | null;
}

export interface PriceGridColumn {
    key: string;
    label: string;
    /**
     * The payments this way of paying splits into, in order. Given, the
     * table also says what one payment works out at, and the read view
     * lays the whole schedule out. One payment, or none given, means
     * paid in full and nothing is worked out.
     */
    payments?: PriceGridPayment[];
}

/** How many payments a way of paying splits into. One means paid in full. */
export function paymentCount(column: PriceGridColumn): number {
    return column.payments?.length ?? 1;
}

/** What one column comes to, cheapest to dearest. */
export interface PriceTotal {
    low: number;
    high: number;
}

/**
 * What one way of paying comes to.
 *
 * NOT the sum of every row, which is the obvious answer and the wrong
 * one. A thing that comes in sizes is several rows, and a student buys
 * one of them, so adding Medium and Large together charges for two
 * uniforms. So each group of sizes contributes its cheapest to the low
 * end and its dearest to the high, and what comes back is a range.
 *
 * A row nothing is charged for on this column stays out of it
 * altogether, and a group whose every size is blank contributes nothing
 * to either end.
 *
 * Where nothing comes in sizes, low and high are the same number and
 * the range reads as the single total it is.
 */
export function columnTotal(
    rows: PriceGridRow[],
    priceAt: (rowKey: string) => number | null,
): PriceTotal {
    const total: PriceTotal = { low: 0, high: 0 };

    for (const group of groupRows(rows)) {
        const priced = group
            .map((row) => priceAt(row.key))
            .filter((centavos): centavos is number => centavos !== null);

        if (priced.length === 0) {
            continue;
        }

        total.low += Math.min(...priced);
        total.high += Math.max(...priced);
    }

    return total;
}

/**
 * What one payment of an amount works out at, or null where there is
 * nothing to work out: paid in full, or not charged at all.
 *
 * Rounded to the nearest centavo, so the payments will not always add
 * back up to the amount exactly. This is a figure to read, not one
 * anybody is charged: a student's actual installments are worked out at
 * enrollment, where the odd centavo has to land somewhere on purpose.
 */
export function perPayment(centavos: number | null, payments: number): number | null {
    if (centavos === null || payments <= 1) {
        return null;
    }

    return Math.round(centavos / payments);
}

/**
 * What one payment of a whole column works out at.
 *
 * Only what is actually spread counts. A fee item paid in full at
 * enrollment is part of the total and no part of a monthly payment, so
 * folding it in would quote a family a figure they are never asked for.
 */
export function perPaymentTotal(
    rows: PriceGridRow[],
    priceAt: (rowKey: string) => number | null,
    payments: number,
): PriceTotal | null {
    if (payments <= 1) {
        return null;
    }

    const spread = spreadRows(rows);

    if (spread.length === 0) {
        return null;
    }

    const total = columnTotal(spread, priceAt);

    return {
        low: Math.round(total.low / payments),
        high: Math.round(total.high / payments),
    };
}

/** The rows actually split across the payments. */
export function spreadRows(rows: PriceGridRow[]): PriceGridRow[] {
    return rows.filter((row) => row.splitAcrossPayments !== false);
}

/** The rows taken in full at enrollment instead. */
export function upfrontRows(rows: PriceGridRow[]): PriceGridRow[] {
    return rows.filter((row) => row.splitAcrossPayments === false);
}

/**
 * Which size has been picked for each thing that comes in several, as
 * the group's key against the row's.
 */
export type ChosenOptions = Record<string, string>;

/**
 * The things that come in more than one size, each with its sizes.
 *
 * What a family pays for a uniform is one price, not three, so the read
 * view asks which size and prices that. A thing with one row has nothing
 * to ask about and is left out of this.
 *
 * @return group key against the rows that make it up
 */
export function optionGroups(rows: PriceGridRow[]): Record<string, PriceGridRow[]> {
    const groups: Record<string, PriceGridRow[]> = {};

    for (const group of groupRows(rows)) {
        const key = group[0].groupKey;

        if (key !== undefined && group.length > 1) {
            groups[key] = group;
        }
    }

    return groups;
}

/**
 * What each choice starts on: the school's own first size.
 *
 * Not the cheapest. The order is the one the school wrote its options
 * in, and a list that silently reorders itself to put the cheapest first
 * is a list the school no longer recognises.
 */
export function firstChoices(rows: PriceGridRow[]): ChosenOptions {
    const chosen: ChosenOptions = {};

    for (const [key, group] of Object.entries(optionGroups(rows))) {
        chosen[key] = group[0].key;
    }

    return chosen;
}

/**
 * The rows as the choices leave them: one line per thing, the picked
 * size standing for the rest.
 *
 * Filtering here rather than teaching every total and schedule about
 * choices. Once the other sizes are gone, adding up what is left is
 * the same job it always was.
 */
export function chosenRows(rows: PriceGridRow[], chosen: ChosenOptions): PriceGridRow[] {
    return rows.filter((row) => {
        const picked = row.groupKey === undefined ? undefined : chosen[row.groupKey];

        return picked === undefined || picked === row.key;
    });
}

/**
 * An amount shared out over a number of payments, to the centavo.
 *
 * Dividing and rounding leaves the payments not adding back up to what
 * was divided. Ten shares of PHP 12,210.55 are PHP 1,221.055 each, and
 * ten of anything rounded from that is five centavos out. So the odd
 * centavos are handed to the earliest payments, one each, until there
 * are none left. The list always sums to exactly what went in.
 *
 * The earliest rather than the last because that is what schools do: a
 * family that has paid every installment should not meet an odd amount
 * at the end of the year.
 *
 * This is a figure to read. A student's real installments are written at
 * enrollment, which is where the rule has to be kept for good.
 *
 * @return list<int> one amount per payment, in whole centavos
 */
export function splitEvenly(centavos: number, payments: number): number[] {
    if (payments <= 0) {
        return [];
    }

    const each = Math.floor(centavos / payments);
    const overflow = centavos - each * payments;

    return Array.from({ length: payments }, (_unused, at) => each + (at < overflow ? 1 : 0));
}

/** Whether a total depends on which size somebody picks. */
export function isRange(total: PriceTotal): boolean {
    return total.low !== total.high;
}

/**
 * The rows gathered into the things they are sizes of.
 *
 * Rows of one thing arrive together, so a run of them sharing a
 * groupKey is one group. A row with no groupKey is a group of one.
 *
 * @return list of groups, in the order the rows were given
 */
function groupRows(rows: PriceGridRow[]): PriceGridRow[][] {
    const groups: PriceGridRow[][] = [];

    for (const row of rows) {
        const previous = groups[groups.length - 1];
        const sameAsPrevious =
            row.groupKey !== undefined &&
            previous !== undefined &&
            previous[0].groupKey === row.groupKey;

        if (sameAsPrevious) {
            previous.push(row);

            continue;
        }

        groups.push([row]);
    }

    return groups;
}
