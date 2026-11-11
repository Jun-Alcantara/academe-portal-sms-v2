import type { IsoDate } from './dates';

/*
 * A school year counted in school days: Monday to Friday. Weekends take no
 * room on a drawn year and are not counted in a term's length, so every
 * position on the drawing is a day a class could actually meet.
 *
 * Days are handled as UTC midnights, so a day never slips into the one
 * before it, whatever the clock on the machine says.
 */

const DAY = 24 * 60 * 60 * 1000;
const time = (iso: IsoDate) => Date.parse(`${iso}T00:00:00Z`);
const iso = (at: number) => new Date(at).toISOString().slice(0, 10);
const isWeekday = (at: number) => ![0, 6].includes(new Date(at).getUTCDay());

/** Every weekday from the first day to the last, inclusive. */
export function schoolDays(startsOn: IsoDate, endsOn: IsoDate): IsoDate[] {
    const days: IsoDate[] = [];

    for (let at = time(startsOn); at <= time(endsOn); at += DAY) {
        if (isWeekday(at)) {
            days.push(iso(at));
        }
    }

    return days;
}

/**
 * Where a date sits among the school days. A start on a weekend counts from
 * the Monday after it; an end on a weekend counts from the Friday before.
 * Dates are compared as text, which for YYYY-MM-DD is date order.
 */
export function dayIndex(days: IsoDate[], date: IsoDate, side: 'start' | 'end'): number {
    if (side === 'start') {
        const found = days.findIndex((day) => day >= date);

        return found === -1 ? days.length - 1 : found;
    }

    const found = days.findLastIndex((day) => day <= date);

    return found === -1 ? 0 : found;
}

export interface Week {
    /** Index of the week's first school day. */
    first: number;
    /** How many school days of it fall inside the year: 1 to 5. */
    length: number;
    /** "W1", "W2", counted within the month the week starts in. */
    label: string;
    month: string;
}

/** The school days grouped into weeks, each numbered within its month. */
export function weeksOf(days: IsoDate[]): Week[] {
    const weeks: Week[] = [];

    days.forEach((day, index) => {
        const startsWeek = index === 0 || new Date(time(day)).getUTCDay() === 1;

        if (startsWeek) {
            const month = new Date(time(day)).toLocaleString('en', {
                month: 'long',
                timeZone: 'UTC',
            });
            const last = weeks[weeks.length - 1];
            const number = last && last.month === month ? Number(last.label.slice(1)) + 1 : 1;
            weeks.push({ first: index, length: 1, label: `W${number}`, month });
        } else {
            weeks[weeks.length - 1].length += 1;
        }
    });

    return weeks;
}

/** Runs of weeks that share a month, for the month names across the top. */
export function monthsOf(weeks: Week[]): { month: string; first: number; length: number }[] {
    const months: { month: string; first: number; length: number }[] = [];

    for (const week of weeks) {
        const last = months[months.length - 1];

        if (last && last.month === week.month) {
            last.length += week.length;
        } else {
            months.push({
                month: week.month,
                first: week.first,
                length: week.length,
            });
        }
    }

    return months;
}
