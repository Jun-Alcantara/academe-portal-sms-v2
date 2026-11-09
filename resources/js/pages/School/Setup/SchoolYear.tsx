import { router } from '@inertiajs/react';
import { useState } from 'react';
import { Card, DateRangePicker, Field, Input, YearTimeline } from '@/components/ui';
import { splitTerms } from '../SchoolYears/splitYear';
import type { TermInput } from '../SchoolYears/TermDates';
import { SetupShell, type WizardProps } from './SetupShell';
import { StepActions } from './StepActions';
import { TermDateCards } from './TermDateCards';

interface Props extends WizardProps {
    schoolYear: { name: string; starts_on: string; ends_on: string } | null;
    termSets: { id: number; name: string; terms: TermInput[] }[];
}

/**
 * Step five. The school year's own dates, then the dates each of its terms
 * runs on, asked once per set of terms the grade levels actually use, so a
 * school is never made to date terms nobody teaches in.
 *
 * The year is drawn as a timeline that moves as dates change, and its name
 * fills itself in from the dates picked.
 */
export default function SchoolYear({ schoolYear, termSets, ...wizard }: Props) {
    const [name, setName] = useState(schoolYear?.name ?? '');
    const [startsOn, setStartsOn] = useState(schoolYear?.starts_on ?? '');
    const [endsOn, setEndsOn] = useState(schoolYear?.ends_on ?? '');
    const [terms, setTerms] = useState<TermInput[]>(() => termSets.flatMap((set) => set.terms));
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);

    const setTermDates = (termId: number, startsOn: string, endsOn: string) =>
        setTerms(
            terms.map((term) =>
                term.term_id === termId
                    ? { ...term, starts_on: startsOn, ends_on: endsOn }
                    : term,
            ),
        );

    return (
        <SetupShell {...wizard}>
            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    setProcessing(true);
                    router.post(
                        window.location.pathname,
                        {
                            name,
                            starts_on: startsOn,
                            ends_on: endsOn,
                            // Flattened to plain values: what the screen holds
                            // carries the term's name for the labels, and the
                            // server has no use for it.
                            terms: terms.map((term) => ({
                                term_id: term.term_id,
                                starts_on: term.starts_on ?? '',
                                ends_on: term.ends_on ?? '',
                            })),
                        },
                        { onError: setErrors, onFinish: () => setProcessing(false) },
                    );
                }}
            >
                <Card title="The school year">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Name" htmlFor="year-name" required error={errors.name}>
                            <Input
                                id="year-name"
                                value={name}
                                placeholder="2026-2027"
                                hasError={Boolean(errors.name)}
                                onChange={(event) => setName(event.target.value)}
                            />
                        </Field>

                        {/* One span rather than two fields. A year drawn on a
                            calendar cannot end before it starts, which is a
                            whole class of mistake that simply stops
                            happening. */}
                        <Field
                            label="Runs from"
                            htmlFor="year-dates"
                            required
                            error={errors.starts_on ?? errors.ends_on}
                        >
                            <DateRangePicker
                                id="year-dates"
                                start={startsOn}
                                end={endsOn}
                                placeholder="Pick the first and last day"
                                hasError={Boolean(errors.starts_on ?? errors.ends_on)}
                                onChange={(start, end) => {
                                    // The name follows the dates until someone types their own.
                                    if (name.trim() === '' || name === yearName(startsOn, endsOn)) {
                                        setName(yearName(start, end));
                                    }
                                    setStartsOn(start);
                                    setEndsOn(end);
                                    // A first draft of every term, which the
                                    // school then moves to its real calendar.
                                    setTerms(splitTerms(termSets, terms, start, end));
                                }}
                            />
                        </Field>
                    </div>
                </Card>

                <div className="mt-3">
                    <Card title="Your year at a glance">
                        <YearTimeline
                            startsOn={startsOn}
                            endsOn={endsOn}
                            rows={termSets.map((termSet) => ({
                                name: termSet.name,
                                terms: termSet.terms.map(
                                    (term) => terms.find((each) => each.term_id === term.term_id) ?? term,
                                ),
                            }))}
                        />
                    </Card>
                </div>

                <TermDateCards
                    termSets={termSets}
                    terms={terms}
                    yearStartsOn={startsOn}
                    yearEndsOn={endsOn}
                    errors={errors}
                    onChange={setTermDates}
                />

                <StepActions processing={processing} error={errors.terms} />
            </form>
        </SetupShell>
    );
}

/** "2026-2027" from a year's first and last day, or empty until both are picked. */
function yearName(startsOn: string, endsOn: string): string {
    return startsOn === '' || endsOn === '' ? '' : `${startsOn.slice(0, 4)}-${endsOn.slice(0, 4)}`;
}
