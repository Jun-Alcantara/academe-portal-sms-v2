import { DateRangePicker, Field } from '@/components/ui';

/** One term, with the dates it runs on if they have been filled in. */
export interface TermInput {
    term_id: number;
    name: string;
    starts_on: string | null;
    ends_on: string | null;
}

/**
 * One term's span.
 *
 * Held to the school year's own dates, so a term cannot be drawn outside the
 * year it belongs to — the server refuses that, and being unable to draw it
 * is a kinder way to find out than being told after saving.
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
    const error = errors[`terms.${index}.starts_on`] ?? errors[`terms.${index}.ends_on`];

    return (
        <div className="grid items-end gap-3 sm:grid-cols-[8rem_1fr]">
            <p className="text-foreground text-sm font-medium sm:pb-2">{term.name}</p>

            <Field label="Runs from" htmlFor={`term-${term.term_id}`} error={error}>
                <DateRangePicker
                    id={`term-${term.term_id}`}
                    start={term.starts_on ?? ''}
                    end={term.ends_on ?? ''}
                    min={yearStartsOn === '' ? undefined : yearStartsOn}
                    max={yearEndsOn === '' ? undefined : yearEndsOn}
                    placeholder="Pick the first and last day"
                    hasError={Boolean(error)}
                    onChange={(start, end) => onChange(term.term_id, start, end)}
                />
            </Field>
        </div>
    );
}
