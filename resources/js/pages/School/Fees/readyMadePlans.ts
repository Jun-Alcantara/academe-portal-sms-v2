import { newRow } from '../rows';
import type { PaymentPlanRow, PaymentRow } from './types';

/**
 * Ready-made Monthly and Quarterly plans, worked out from the school year.
 *
 * Every payment falls on the last weekday of its month, the day a school
 * office is most likely open and a parent most likely paid. A date never
 * falls outside the school year: a year ending mid-month moves its last
 * payment back to the last weekday before the end.
 */

const MONTH_NAMES = [
    'January',
    'February',
    'March',
    'April',
    'May',
    'June',
    'July',
    'August',
    'September',
    'October',
    'November',
    'December',
];

export const QUARTER_NAMES = ['1st Payment', '2nd Payment', '3rd Payment', 'Last Payment'];

interface YearMonth {
    year: number;
    /** 0 for January. */
    month: number;
}

/** One payment a month, named for the month, from the year's first month to its last. */
export function monthlyPlan(startsOn: string, endsOn: string): PaymentPlanRow {
    const payments = monthsBetween(startsOn, endsOn).map((month) =>
        payment(MONTH_NAMES[month.month], dueIn(month, startsOn, endsOn)),
    );

    return plan('Monthly', payments);
}

/**
 * Four payments. The year's months are cut into four runs, any spare months
 * going to the earliest runs (ten months is 3, 3, 2 and 2), and each payment
 * is due at the end of its run.
 */
export function quarterlyPlan(startsOn: string, endsOn: string): PaymentPlanRow {
    const months = monthsBetween(startsOn, endsOn);
    let last = -1;

    const payments = QUARTER_NAMES.map((name, quarter) => {
        const size = Math.floor(months.length / 4) + (quarter < months.length % 4 ? 1 : 0);
        last = Math.min(Math.max(last + size, 0), months.length - 1);

        return payment(name, dueIn(months[last], startsOn, endsOn));
    });

    return plan('Quarterly', payments);
}

function plan(name: string, payments: PaymentRow[]): PaymentPlanRow {
    return { ...newRow(name), payments, dependants: [], removeUrl: null };
}

function payment(name: string, dueOn: string): PaymentRow {
    return { ...newRow(name), dueOn };
}

/** Every month the year touches, the first and last included. */
function monthsBetween(startsOn: string, endsOn: string): YearMonth[] {
    const start = parse(startsOn);
    const end = parse(endsOn);
    const months: YearMonth[] = [];

    for (let at = start.year * 12 + start.month; at <= end.year * 12 + end.month; at++) {
        months.push({ year: Math.floor(at / 12), month: at % 12 });
    }

    return months;
}

/** The last weekday of the month, kept inside the school year. */
function dueIn(month: YearMonth, startsOn: string, endsOn: string): string {
    const lastDay = iso(new Date(Date.UTC(month.year, month.month + 1, 0)));
    const due = weekdayOnOrBefore(lastDay < endsOn ? lastDay : endsOn);

    return due < startsOn ? startsOn : due;
}

function weekdayOnOrBefore(day: string): string {
    const date = new Date(`${day}T00:00:00Z`);

    while (date.getUTCDay() === 0 || date.getUTCDay() === 6) {
        date.setUTCDate(date.getUTCDate() - 1);
    }

    return iso(date);
}

function parse(day: string): YearMonth {
    const [year, month] = day.split('-').map(Number);

    return { year, month: month - 1 };
}

function iso(date: Date): string {
    return date.toISOString().slice(0, 10);
}
