import { TermPlannerHeader } from './TermPlannerHeader';
import { TermPlannerRow } from './TermPlannerRow';
import { schoolDays, weeksOf } from './schoolDays';

export interface PlannerTerm {
    term_id: number;
    name: string;
    starts_on: string | null;
    ends_on: string | null;
}

export interface PlannerRow {
    /** The set of terms the row shows, such as Quarters. */
    name: string;
    terms: PlannerTerm[];
}

export type TermDatesUpdate = {
    term_id: number;
    starts_on: string;
    ends_on: string;
};

/** Room per school day: a week is five of these. Long years scroll sideways. */
const DAY_WIDTH = 8;

/**
 * A school year drawn like a planning sheet: months and their weeks across
 * the top, a row per set of terms, and each term a bar from its first school
 * day to its last. Weekends take no room and are not counted.
 *
 * Dragging the line where a term starts or ends changes its dates. Pulling
 * an edge away from the next term leaves a break; pushing it into the next
 * term moves that term along, so terms never overlap.
 */
export function TermPlanner({
    startsOn,
    endsOn,
    rows,
    onChange,
}: {
    startsOn: string;
    endsOn: string;
    rows: PlannerRow[];
    onChange: (updates: TermDatesUpdate[]) => void;
}) {
    const days = startsOn !== '' && endsOn > startsOn ? schoolDays(startsOn, endsOn) : [];

    if (days.length === 0) {
        return (
            <p className="bg-muted text-muted-foreground rounded-xl px-4 py-6 text-center text-xs">
                Set SY Start and SY End to see the year drawn here.
            </p>
        );
    }

    const weeks = weeksOf(days);
    const dayCount = days.length;

    return (
        <div className="overflow-x-auto">
            <div className="grid grid-cols-[6rem_1fr]" style={{ minWidth: `calc(6rem + ${dayCount * DAY_WIDTH}px)` }}>
                <span className="bg-card sticky left-0 z-20" />
                <TermPlannerHeader weeks={weeks} dayCount={dayCount} />

                {rows.map((row) => [
                    <span
                        key={`${row.name}-label`}
                        className="bg-card text-foreground sticky left-0 z-20 truncate py-2 pe-2 text-end text-xs font-semibold"
                    >
                        {row.name}
                    </span>,
                    <TermPlannerRow
                        key={row.name}
                        name={row.name}
                        terms={row.terms}
                        days={days}
                        weeks={weeks}
                        onChange={onChange}
                    />,
                ])}
            </div>
        </div>
    );
}
