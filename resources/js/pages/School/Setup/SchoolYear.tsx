import { router } from '@inertiajs/react';
import { useState } from 'react';
import { Card, DateRangePicker, Field, Input } from '@/components/ui';
import { splitTerms } from '../SchoolYears/splitYear';
import { TermDates, type TermInput } from '../SchoolYears/TermDates';
import { SetupShell, type WizardProps } from './SetupShell';
import { StepActions } from './StepActions';

interface Props extends WizardProps {
    schoolYear: { name: string; starts_on: string; ends_on: string } | null;
    termSets: { id: number; name: string; terms: TermInput[] }[];
}

/**
 * Step five. The school year's own dates, then the dates each of its terms
 * runs on, asked once per set of terms the grade levels actually use, so a
 * school is never made to date terms nobody teaches in.
 */
export default function SchoolYear({ schoolYear, termSets, ...wizard }: Props) {
    const [name, setName] = useState(schoolYear?.name ?? '');
    const [startsOn, setStartsOn] = useState(schoolYear?.starts_on ?? '');
    const [endsOn, setEndsOn] = useState(schoolYear?.ends_on ?? '');
    const [terms, setTerms] = useState<TermInput[]>(() => termSets.flatMap((set) => set.terms));
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);

    const termAt = (termId: number) => terms.findIndex((term) => term.term_id === termId);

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

                <div className="mt-3 space-y-3">
                    {termSets.map((termSet) => (
                        <Card key={termSet.id} title={termSet.name}>
                            <div className="space-y-3">
                                {termSet.terms.map((term) => (
                                    <TermDates
                                        key={term.term_id}
                                        term={terms[termAt(term.term_id)] ?? term}
                                        index={termAt(term.term_id)}
                                        yearStartsOn={startsOn}
                                        yearEndsOn={endsOn}
                                        errors={errors}
                                        onChange={setTermDates}
                                    />
                                ))}
                            </div>
                        </Card>
                    ))}
                </div>

                <StepActions processing={processing} error={errors.terms} />
            </form>
        </SetupShell>
    );
}
