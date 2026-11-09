import { bandTone } from './bandTones';

export interface TimelineTerm {
    name: string;
    /** Dates as YYYY-MM-DD. A term missing either is left off the drawing. */
    starts_on: string | null;
    ends_on: string | null;
}

export interface TimelineRow {
    /** What the row is, such as the set of terms it shows. */
    name: string;
    terms: TimelineTerm[];
}

interface YearTimelineProps {
    startsOn: string;
    endsOn: string;
    rows: TimelineRow[];
}

const DAY = 24 * 60 * 60 * 1000;

/**
 * A school year drawn to scale: the months along the top, and each set of
 * terms as a row of blocks sitting where its dates fall.
 *
 * Dates in a list say little about how a year is shaped. Drawn, a short
 * second quarter or a gap over Christmas shows at once, and a block moves
 * the moment a date is changed.
 */
export function YearTimeline({ startsOn, endsOn, rows }: YearTimelineProps) {
    const start = toTime(startsOn);
    const end = toTime(endsOn);

    if (start === null || end === null || end <= start) {
        return (
            <p className="bg-muted text-muted-foreground rounded-xl px-4 py-6 text-center text-xs">
                Pick the first and last day of the year to see it drawn here.
            </p>
        );
    }

    const span = end - start + DAY;
    const at = (time: number) => `${(Math.min(Math.max(time - start, 0), span) / span) * 100}%`;

    return (
        <div className="space-y-2">
            <div className="relative ms-24 h-4" aria-hidden="true">
                {months(start, end).map((month) => (
                    <span
                        key={month.time}
                        className="text-muted-foreground absolute top-0 text-[11px]"
                        style={{ left: at(month.time) }}
                    >
                        {month.label}
                    </span>
                ))}
            </div>

            {rows.map((row) => (
                <div key={row.name} className="flex items-center gap-2">
                    <span className="text-foreground w-22 shrink-0 truncate text-xs font-semibold">{row.name}</span>
                    <ol aria-label={row.name} className="bg-muted relative h-7 grow rounded-md">
                        {row.terms.map((term, index) => {
                            const from = toTime(term.starts_on);
                            const to = toTime(term.ends_on);

                            if (from === null || to === null || to < from) {
                                return null;
                            }

                            const tone = bandTone(index);
                            const weeks = Math.max(1, Math.round((to - from + DAY) / (7 * DAY)));

                            return (
                                <li
                                    key={index}
                                    title={`${term.name}: about ${weeks} weeks`}
                                    className={`absolute inset-y-0 flex items-center justify-center overflow-hidden rounded-md border-2 border-card px-1 text-[11px] font-semibold transition-[left,width] duration-300 ${tone.fill} ${tone.text}`}
                                    style={{ left: at(from), width: `calc(${at(to + DAY)} - ${at(from)})` }}
                                >
                                    <span className="truncate">{term.name}</span>
                                    <span className="sr-only">, about {weeks} weeks</span>
                                </li>
                            );
                        })}
                    </ol>
                </div>
            ))}
        </div>
    );
}

function toTime(date: string | null): number | null {
    if (!date) {
        return null;
    }

    const time = Date.parse(`${date}T00:00:00Z`);

    return Number.isNaN(time) ? null : time;
}

/** The first of every month inside the year, plus the year's own first day. */
function months(start: number, end: number): { time: number; label: string }[] {
    const marks: { time: number; label: string }[] = [];
    const cursor = new Date(start);
    cursor.setUTCDate(1);

    while (cursor.getTime() <= end) {
        const time = Math.max(cursor.getTime(), start);
        marks.push({ time, label: cursor.toLocaleString('en', { month: 'short', timeZone: 'UTC' }) });
        cursor.setUTCMonth(cursor.getUTCMonth() + 1);
    }

    // Every other month on a long year, so the labels never overlap.
    return marks.length > 7 ? marks.filter((_, index) => index % 2 === 0) : marks;
}
