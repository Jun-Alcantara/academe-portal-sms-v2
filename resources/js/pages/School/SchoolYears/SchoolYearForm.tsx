import { router } from '@inertiajs/react';
import { useState } from 'react';
import { asReadable, Button, Card, DateEntry, dayAfter, Field, Input } from '@/components/ui';
import { splitTerms } from './splitYear';
import type { TermInput } from './TermDates';
import { TermSetCards } from './TermSetCards';

/** A set of terms, and the terms in it that need dating every year. */
export interface TermSet {
    id: number;
    name: string;
    terms: { term_id: number; name: string }[];
}

/** What a school year is before it is saved. */
export interface SchoolYearDraft {
    name: string;
    starts_on: string;
    ends_on: string;
    /** The dates already filled in, by term id. */
    terms: Record<number, { starts_on: string; ends_on: string }>;
}

/**
 * Adding a school year, or correcting one that has not closed.
 *
 * The same form does both: what a school year is does not change between
 * adding one and fixing one, and a second form would be a second place for
 * the rules to drift.
 */
export function SchoolYearForm({
    title,
    action,
    termSets,
    draft,
    submitLabel,
    onDone,
}: {
    title: string;
    action: string;
    termSets: TermSet[];
    draft: SchoolYearDraft;
    submitLabel: string;
    onDone: () => void;
}) {
    const [name, setName] = useState(draft.name);
    const [startsOn, setStartsOn] = useState(draft.starts_on);
    const [endsOn, setEndsOn] = useState(draft.ends_on);
    const [terms, setTerms] = useState<TermInput[]>(() =>
        termSets.flatMap((set) =>
            set.terms.map((term) => ({
                term_id: term.term_id,
                name: term.name,
                starts_on: draft.terms[term.term_id]?.starts_on ?? null,
                ends_on: draft.terms[term.term_id]?.ends_on ?? null,
            })),
        ),
    );
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);

    const setTermDates = (termId: number, from: string, to: string) =>
        setTerms(
            terms.map((term) =>
                term.term_id === termId ? { ...term, starts_on: from, ends_on: to } : term,
            ),
        );

    const endsTooEarly =
        startsOn !== '' && endsOn !== '' && endsOn <= startsOn
            ? `This is before SY Start. Set a new SY End after ${asReadable(startsOn)}.`
            : '';

    /*
     * A new span for the year redraws every term inside it as a first
     * draft, once both ends are there and the end comes after the start.
     */
    const setYearDates = (from: string, to: string) => {
        setStartsOn(from);
        setEndsOn(to);

        if (from !== '' && to > from) {
            setTerms(splitTerms(termSets, terms, from, to));
        }
    };

    return (
        <form
            onSubmit={(event) => {
                event.preventDefault();
                setProcessing(true);
                router.post(
                    action,
                    {
                        name,
                        starts_on: startsOn,
                        ends_on: endsOn,
                        terms: terms.map((term) => ({
                            term_id: term.term_id,
                            starts_on: term.starts_on ?? '',
                            ends_on: term.ends_on ?? '',
                        })),
                    },
                    {
                        preserveScroll: true,
                        onError: setErrors,
                        onSuccess: () => {
                            setErrors({});
                            onDone();
                        },
                        onFinish: () => setProcessing(false),
                    },
                );
            }}
        >
            <Card title={title}>
                <div className="grid gap-4 sm:grid-cols-3">
                    <Field label="Name" htmlFor="year-name" required error={errors.name} help="Such as 2026-2027.">
                        <Input
                            id="year-name"
                            value={name}
                            hasError={Boolean(errors.name)}
                            onChange={(event) => setName(event.target.value)}
                        />
                    </Field>

                    {/* Two fields that can be typed, the same as in school
                        setup: a school knows its first and last day, and
                        reaching them month by month on one calendar is slow. */}
                    <Field label="SY Start" htmlFor="year-starts" required error={errors.starts_on}>
                        <DateEntry
                            id="year-starts"
                            value={startsOn}
                            hasError={Boolean(errors.starts_on)}
                            readableBelow
                            onChange={(start, problem) => {
                                setErrors({ ...errors, starts_on: problem ?? '' });
                                setYearDates(start, endsOn);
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
                                setErrors({ ...errors, ends_on: problem ?? '' });
                                setYearDates(startsOn, end);
                            }}
                        />
                    </Field>
                </div>
            </Card>

            <TermSetCards
                termSets={termSets}
                terms={terms}
                yearStartsOn={startsOn}
                yearEndsOn={endsOn}
                errors={errors}
                onChange={setTermDates}
            />

            <div className="mt-4 flex items-center gap-x-2">
                <Button type="submit" loading={processing}>
                    {submitLabel}
                </Button>
                <Button type="button" variant="secondary" onClick={onDone}>
                    Cancel
                </Button>
                {errors.terms && <p className="text-destructive text-sm">{errors.terms}</p>}
            </div>
        </form>
    );
}
