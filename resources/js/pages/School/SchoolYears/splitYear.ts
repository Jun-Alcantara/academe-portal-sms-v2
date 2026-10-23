const DAY = 24 * 60 * 60 * 1000;

/** "2026-06-01" as a count of days, in UTC so a clock change never shifts it. */
const toDay = (iso: string) => {
    const [year, month, day] = iso.split('-').map(Number);

    return Date.UTC(year, month - 1, day) / DAY;
};

const toIso = (day: number) => new Date(day * DAY).toISOString().slice(0, 10);

/**
 * A school year cut into a number of back-to-back terms of near-equal length.
 *
 * Only a starting point: the school moves the dates afterwards to match its
 * real calendar. Where the days do not divide evenly, the later terms take
 * the extra day. Nothing comes back when the year is not a whole span yet,
 * or has fewer days than terms.
 */
export function splitYear(
    startsOn: string,
    endsOn: string,
    count: number,
): { starts_on: string; ends_on: string }[] {
    if (startsOn === '' || endsOn === '' || count < 1) {
        return [];
    }

    const first = toDay(startsOn);
    const length = toDay(endsOn) - first + 1;

    if (length < count) {
        return [];
    }

    return Array.from({ length: count }, (_, index) => ({
        starts_on: toIso(first + Math.floor((index * length) / count)),
        ends_on: toIso(first + Math.floor(((index + 1) * length) / count) - 1),
    }));
}

/**
 * Every term redrawn for a new span of the year, each set of terms divided
 * evenly on its own. Terms in no set given here are left as they are.
 *
 * Terms are redrawn rather than kept, because ones left from the old span
 * would sit partly outside the new one.
 */
export function splitTerms<Term extends { term_id: number }>(
    termSets: { terms: { term_id: number }[] }[],
    terms: Term[],
    startsOn: string,
    endsOn: string,
): Term[] {
    const split = new Map(
        termSets.flatMap((set) => {
            const spans = splitYear(startsOn, endsOn, set.terms.length);

            return set.terms.map((term, index) => [term.term_id, spans[index]] as const);
        }),
    );

    return terms.map((term) => {
        const span = split.get(term.term_id);

        return span ? { ...term, ...span } : term;
    });
}
