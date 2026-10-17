import { router } from '@inertiajs/react';
import { useState } from 'react';
import { Card, DateInput, Field, Input } from '@/components/ui';
import { SetupShell, type WizardProps } from './SetupShell';
import { StepActions } from './StepActions';

interface TermInput {
    term_id: number;
    name: string;
    starts_on: string | null;
    ends_on: string | null;
}

interface Props extends WizardProps {
    schoolYear: { name: string; starts_on: string; ends_on: string } | null;
    termSets: { id: number; name: string; terms: TermInput[] }[];
}

/**
 * Step five. The school year's own dates, then the dates each of its terms
 * runs on — asked once per set of terms the grade levels actually use, so a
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

    const setTerm = (termId: number, field: 'starts_on' | 'ends_on', value: string) =>
        setTerms(
            terms.map((term) => (term.term_id === termId ? { ...term, [field]: value } : term)),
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

                        <Field label="Starts" htmlFor="year-start" required error={errors.starts_on}>
                            <DateInput
                                id="year-start"
                                value={startsOn}
                                hasError={Boolean(errors.starts_on)}
                                onChange={(event) => setStartsOn(event.target.value)}
                            />
                        </Field>

                        <Field label="Ends" htmlFor="year-end" required error={errors.ends_on}>
                            <DateInput
                                id="year-end"
                                value={endsOn}
                                hasError={Boolean(errors.ends_on)}
                                onChange={(event) => setEndsOn(event.target.value)}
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
                                        errors={errors}
                                        onChange={setTerm}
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

function TermDates({
    term,
    index,
    errors,
    onChange,
}: {
    term: TermInput;
    index: number;
    errors: Record<string, string>;
    onChange: (termId: number, field: 'starts_on' | 'ends_on', value: string) => void;
}) {
    return (
        <div className="grid items-end gap-3 sm:grid-cols-3">
            <p className="text-foreground text-sm font-medium sm:pb-2">{term.name}</p>

            <Field
                label="Starts"
                htmlFor={`term-${term.term_id}-start`}
                error={errors[`terms.${index}.starts_on`]}
            >
                <DateInput
                    id={`term-${term.term_id}-start`}
                    value={term.starts_on ?? ''}
                    hasError={Boolean(errors[`terms.${index}.starts_on`])}
                    onChange={(event) => onChange(term.term_id, 'starts_on', event.target.value)}
                />
            </Field>

            <Field
                label="Ends"
                htmlFor={`term-${term.term_id}-end`}
                error={errors[`terms.${index}.ends_on`]}
            >
                <DateInput
                    id={`term-${term.term_id}-end`}
                    value={term.ends_on ?? ''}
                    hasError={Boolean(errors[`terms.${index}.ends_on`])}
                    onChange={(event) => onChange(term.term_id, 'ends_on', event.target.value)}
                />
            </Field>
        </div>
    );
}
