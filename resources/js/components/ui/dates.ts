/** Dates travel as "2026-06-01": what the calendar emits, and what the server stores. */
export type IsoDate = string;

/**
 * One date, as a person would write it: "June 01, 2026".
 *
 * Built from the parts rather than parsed from the string, because
 * `new Date('2026-06-01')` is midnight UTC, which, anywhere behind UTC,
 * is the day before the one that was picked.
 */
export function asReadable(iso: IsoDate): string {
    const [year, month, day] = iso.split('-').map(Number);

    return new Date(year, month - 1, day).toLocaleDateString('en-US', {
        month: 'long',
        day: '2-digit',
        year: 'numeric',
    });
}

/**
 * What is wrong with a typed date, in words a person can act on, or null
 * when it is a real day inside the limits. An empty box is not a problem
 * here; whether the date is required is the form's business.
 */
export function problemWith(typed: string, min?: IsoDate, max?: IsoDate): string | null {
    if (typed === '') {
        return null;
    }

    if (!/^\d{4}-\d{2}-\d{2}$/.test(typed)) {
        return 'Type the date as year-month-day, like 2027-06-08.';
    }

    const [year, month, day] = typed.split('-').map(Number);
    const date = new Date(year, month - 1, day);

    // JavaScript rolls February 30 over into March, so a real day reads back unchanged.
    if (date.getFullYear() !== year || date.getMonth() !== month - 1 || date.getDate() !== day) {
        return `${typed} is not a real day. Check the month and the day.`;
    }

    // ISO dates of the same length sort the same way as the days they name.
    if (min && typed < min) {
        return `Pick ${asReadable(min)} or later.`;
    }

    if (max && typed > max) {
        return `Pick ${asReadable(max)} or earlier.`;
    }

    return null;
}

/** The day after, for "has to end after it starts". */
export function dayAfter(iso: IsoDate): IsoDate {
    const [year, month, day] = iso.split('-').map(Number);
    const next = new Date(year, month - 1, day + 1);
    const pad = (n: number) => String(n).padStart(2, '0');

    return `${next.getFullYear()}-${pad(next.getMonth() + 1)}-${pad(next.getDate())}`;
}
