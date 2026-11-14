import { router } from '@inertiajs/react';
import { useState } from 'react';
import { asReadable, Card, DateEntry, dayAfter, Field, Input } from '@/components/ui';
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
 * The year's name fills itself in from the dates picked. (The drag-to-set
 * year chart, TermPlanner, is held back from this step until it works well.)
 */
export default function SchoolYear({ schoolYear, termSets, ...wizard }: Props) {
    const [name, setName] = useState(schoolYear?.name ?? '');
    const [startsOn, setStartsOn] = useState(schoolYear?.starts_on ?? '');
    const [endsOn, setEndsOn] = useState(schoolYear?.ends_on ?? '');
    const [terms, setTerms] = useState<TermInput[]>(() => termSets.flatMap((set) => set.terms));
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);

    /* An end set first and a start moved past it afterwards: the end is the one to change. */
    const endsTooEarly =
        startsOn !== '' && endsOn !== '' && endsOn <= startsOn
            ? `This is before SY Start. Set a new SY End after ${asReadable(startsOn)}.`
            : '';

    const changeDates = (start: string, end: string) => {
        // The name follows the dates until someone types their own.
        if (name.trim() === '' || name === yearName(startsOn, endsOn)) {
            setName(yearName(start, end));
        }
        setStartsOn(start);
        setEndsOn(end);

        // A first draft of every term, which the school then moves to its real calendar.
        if (start !== '' && end > start) {
            setTerms(splitTerms(termSets, terms, start, end));
        }
    };

    const setTermDates = (termId: number, startsOn: string, endsOn: string) =>
        setTerms(
            terms.map((term) => (term.term_id === termId ? { ...term, starts_on: startsOn, ends_on: endsOn } : term)),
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
                        {
                            onError: setErrors,
                            onFinish: () => setProcessing(false),
                        },
                    );
                }}
            >
                <Card title="The school year">
                    <div className="grid gap-4 sm:grid-cols-3">
                        <Field label="Name" htmlFor="year-name" required error={errors.name}>
                            <Input
                                id="year-name"
                                value={name}
                                placeholder="2026-2027"
                                hasError={Boolean(errors.name)}
                                onChange={(event) => setName(event.target.value)}
                            />
                        </Field>

                        {/* Two fields that can be typed, rather than one span
                            drawn on a calendar: a school knows its first and
                            last day, and reaching them month by month cost the
                            people testing it more than anything else here. */}
                        <Field label="SY Start" htmlFor="year-starts" required error={errors.starts_on}>
                            <DateEntry
                                id="year-starts"
                                value={startsOn}
                                hasError={Boolean(errors.starts_on)}
                                readableBelow
                                onChange={(start, problem) => {
                                    setErrors({
                                        ...errors,
                                        starts_on: problem ?? '',
                                    });
                                    changeDates(start, endsOn);
                                }}
                            />
                        </Field>

                        <Field label="SY End" htmlFor="year-ends" required error={errors.ends_on || endsTooEarly}>
                            <DateEntry
                                id="year-ends"
                                value={endsOn}
                                min={startsOn === '' ? undefined : dayAfter(startsOn)}
                                hasError={Boolean(errors.ends_on || endsTooEarly)}
                                readableBelow
                                onChange={(end, problem) => {
                                    setErrors({
                                        ...errors,
                                        ends_on: problem ?? '',
                                    });
                                    changeDates(startsOn, end);
                                }}
                            />
                        </Field>
                    </div>
                </Card>

                <TermDateCards
                    termSets={termSets}
                    terms={terms}
                    yearStartsOn={startsOn}
                    yearEndsOn={endsTooEarly ? '' : endsOn}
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
