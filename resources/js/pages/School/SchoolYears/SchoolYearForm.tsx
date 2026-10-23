import { router } from '@inertiajs/react';
import { useState } from 'react';
import { Button, Card, DateRangePicker, Field, Input } from '@/components/ui';
import { splitYear } from './splitYear';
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

    /*
     * A new span for the year redraws every term inside it, each set divided
     * evenly on its own. The terms are only a first draft from here, and
     * ones left from the old span would sit partly outside the new one.
     */
    const setYearDates = (from: string, to: string) => {
        setStartsOn(from);
        setEndsOn(to);

        const split = new Map(
            termSets.flatMap((set) => {
                const spans = splitYear(from, to, set.terms.length);

                return set.terms.map((term, index) => [term.term_id, spans[index]] as const);
            }),
        );

        setTerms(
            terms.map((term) => {
                const span = split.get(term.term_id);

                return span ? { ...term, ...span } : term;
            }),
        );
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

                    {/* One span rather than two fields: a year drawn on a
                        calendar cannot end before it starts. */}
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
                            onChange={setYearDates}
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
