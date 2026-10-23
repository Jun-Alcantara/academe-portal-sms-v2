import { DatePicker, Field } from '@/components/ui';

/** One term, with the dates it runs on if they have been filled in. */
export interface TermInput {
    term_id: number;
    name: string;
    starts_on: string | null;
    ends_on: string | null;
}

/**
 * One term's first and last day, each picked on its own.
 *
 * Held to the school year's own dates, so a term cannot be drawn outside the
 * year it belongs to, and each end is held to the other, so it cannot run
 * backwards. The server refuses both, and being unable to pick them is a
 * kinder way to find out than being told after saving.
 *
 * Shared by the school year step of setup and the School years screen, the
 * same way SaveSchoolYear is shared between them on the server.
 */
export function TermDates({
    term,
    index,
    yearStartsOn,
    yearEndsOn,
    errors,
    onChange,
}: {
    term: TermInput;
    index: number;
    yearStartsOn: string;
    yearEndsOn: string;
    errors: Record<string, string>;
    onChange: (termId: number, startsOn: string, endsOn: string) => void;
}) {
    const startsOn = term.starts_on ?? '';
    const endsOn = term.ends_on ?? '';
    const startError = errors[`terms.${index}.starts_on`];
    const endError = errors[`terms.${index}.ends_on`];
    const orNothing = (date: string) => (date === '' ? undefined : date);

    return (
        <div className="grid items-end gap-3 sm:grid-cols-[8rem_1fr_1fr]">
            <p className="text-foreground text-sm font-medium sm:pb-2">{term.name}</p>

            <Field label="Starts on" htmlFor={`term-${term.term_id}-starts-on`} error={startError}>
                <DatePicker
                    id={`term-${term.term_id}-starts-on`}
                    value={startsOn}
                    min={orNothing(yearStartsOn)}
                    max={orNothing(endsOn) ?? orNothing(yearEndsOn)}
                    placeholder="Pick the first day"
                    hasError={Boolean(startError)}
                    onChange={(value) => onChange(term.term_id, value, endsOn)}
                />
            </Field>

            <Field label="Ends on" htmlFor={`term-${term.term_id}-ends-on`} error={endError}>
                <DatePicker
                    id={`term-${term.term_id}-ends-on`}
                    value={endsOn}
                    min={orNothing(startsOn) ?? orNothing(yearStartsOn)}
                    max={orNothing(yearEndsOn)}
                    placeholder="Pick the last day"
                    hasError={Boolean(endError)}
                    onChange={(value) => onChange(term.term_id, startsOn, value)}
                />
            </Field>
        </div>
    );
}
