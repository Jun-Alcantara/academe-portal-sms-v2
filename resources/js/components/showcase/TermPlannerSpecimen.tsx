import { useState } from 'react';
import { TermPlanner, type PlannerRow } from '@/components/ui';

const START = '2026-06-08';
const END = '2027-04-09';

const ROWS: PlannerRow[] = [
    {
        name: 'Quarters',
        terms: [
            {
                term_id: 1,
                name: 'Q1',
                starts_on: '2026-06-08',
                ends_on: '2026-08-21',
            },
            {
                term_id: 2,
                name: 'Q2',
                starts_on: '2026-08-24',
                ends_on: '2026-11-06',
            },
            {
                term_id: 3,
                name: 'Q3',
                starts_on: '2026-11-09',
                ends_on: '2027-01-29',
            },
            {
                term_id: 4,
                name: 'Q4',
                starts_on: '2027-02-01',
                ends_on: '2027-04-09',
            },
        ],
    },
    {
        name: 'Semesters',
        terms: [
            {
                term_id: 5,
                name: '1st Sem',
                starts_on: '2026-06-08',
                ends_on: '2026-10-30',
            },
            {
                term_id: 6,
                name: '2nd Sem',
                starts_on: '2026-11-02',
                ends_on: '2027-04-09',
            },
        ],
    },
];

/** A working TermPlanner: drag an edge and the dates under it follow. */
export function TermPlannerSpecimen() {
    const [rows, setRows] = useState(ROWS);

    return (
        <div className="space-y-4">
            <TermPlanner
                startsOn={START}
                endsOn={END}
                rows={rows}
                onChange={(updates) =>
                    setRows(
                        rows.map((row) => ({
                            ...row,
                            terms: row.terms.map((term) => ({
                                ...term,
                                ...updates.find((update) => update.term_id === term.term_id),
                            })),
                        })),
                    )
                }
            />

            <p className="text-muted-foreground text-xs" data-testid="planner-dates">
                {rows
                    .flatMap((row) => row.terms)
                    .map((term) => `${term.name} ${term.starts_on} to ${term.ends_on}`)
                    .join(' · ')}
            </p>

            <TermPlanner startsOn="" endsOn="" rows={rows} onChange={() => {}} />
        </div>
    );
}
