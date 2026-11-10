import type { PlannerTerm, TermDatesUpdate } from './TermPlanner';
import { TermBar } from './TermBar';
import { TermEdge } from './TermEdge';
import { WeekLines } from './TermPlannerHeader';
import { dayIndex, type Week } from './schoolDays';

type DatedTerm = PlannerTerm & { starts_on: string; ends_on: string; first: number; last: number };

/**
 * One set of terms on a drawn year: its bars, and a handle on each term's
 * start and end.
 *
 * Every term has its own two edges, so pulling one away from its neighbour
 * leaves a break between them. Pushing an edge into the next term moves that
 * term's edge along with it instead, so terms never overlap, and no term
 * shrinks below one school day.
 *
 * Edges are counted in "gaps" between school days: gap 0 is before the first
 * school day, and a term runs from the gap before its first day to the gap
 * after its last.
 */
export function TermPlannerRow({
    name,
    terms,
    days,
    weeks,
    onChange,
}: {
    name: string;
    terms: PlannerTerm[];
    /** Every school day of the year, in order. */
    days: string[];
    weeks: Week[];
    onChange: (updates: TermDatesUpdate[]) => void;
}) {
    const dayCount = days.length;
    const dated: DatedTerm[] = terms
        .filter((term) => Boolean(term.starts_on && term.ends_on && term.ends_on >= term.starts_on))
        .map((term) => ({
            ...(term as PlannerTerm & { starts_on: string; ends_on: string }),
            first: dayIndex(days, term.starts_on as string, 'start'),
            last: dayIndex(days, term.ends_on as string, 'end'),
        }))
        .sort((a, b) => a.first - b.first);

    const send = (changed: DatedTerm[]) =>
        onChange(
            changed.map((term) => ({
                term_id: term.term_id,
                starts_on: days[term.first],
                ends_on: days[term.last],
            })),
        );

    /* A start dragged back into the term before it takes that term's end along. */
    const moveStart = (index: number, gap: number) => {
        const term = { ...dated[index], first: gap };
        const before = dated[index - 1];

        send(before && before.last >= gap ? [{ ...before, last: gap - 1 }, term] : [term]);
    };

    /* An end dragged on into the term after it takes that term's start along. */
    const moveEnd = (index: number, gap: number) => {
        const term = { ...dated[index], last: gap - 1 };
        const after = dated[index + 1];

        send(after && after.first <= gap - 1 ? [term, { ...after, first: gap }] : [term]);
    };

    return (
        <div data-track role="group" aria-label={name} className="relative h-8 border-b border-border">
            <WeekLines weeks={weeks} dayCount={dayCount} />

            {dated.map((term, index) => (
                <TermBar
                    key={term.term_id}
                    {...term}
                    startsOn={term.starts_on}
                    endsOn={term.ends_on}
                    dayCount={dayCount}
                    toneIndex={index}
                />
            ))}

            {dated.map((term, index) => [
                <TermEdge
                    key={`${term.term_id}-start`}
                    side="start"
                    gap={term.first}
                    dayCount={dayCount}
                    lowest={index === 0 ? 0 : dated[index - 1].first + 1}
                    highest={term.last}
                    label={`Start of ${term.name}`}
                    onMove={(gap) => moveStart(index, gap)}
                />,
                <TermEdge
                    key={`${term.term_id}-end`}
                    side="end"
                    gap={term.last + 1}
                    dayCount={dayCount}
                    lowest={term.first + 1}
                    highest={index === dated.length - 1 ? dayCount : dated[index + 1].last}
                    label={`End of ${term.name}`}
                    onMove={(gap) => moveEnd(index, gap)}
                />,
            ])}
        </div>
    );
}
