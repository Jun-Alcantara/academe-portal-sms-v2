import { useState } from 'react';
import { DateEntry, Field } from '@/components/ui';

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
    compact = false,
}: {
    term: TermInput;
    index: number;
    yearStartsOn: string;
    yearEndsOn: string;
    errors: Record<string, string>;
    onChange: (termId: number, startsOn: string, endsOn: string) => void;
    /**
     * For a card that labels its columns once at the top: the "Starts on"
     * and "Ends on" labels are kept for screen readers only, and the term's
     * length in weeks shows under its name. The dates read 06/08/2027,
     * spelled out under each box.
     */
    compact?: boolean;
}) {
    const startsOn = term.starts_on ?? '';
    const endsOn = term.ends_on ?? '';
    /* What was wrong with a typed date, said before the server's complaint. */
    const [typed, setTyped] = useState({ start: '', end: '' });
    const startError = typed.start || errors[`terms.${index}.starts_on`];
    const endError = typed.end || errors[`terms.${index}.ends_on`];
    const orNothing = (date: string) => (date === '' ? undefined : date);

    return (
        <div
            className={`grid gap-3 sm:grid-cols-[8rem_1fr_1fr] ${compact ? 'items-start sm:[&_label]:sr-only' : 'items-end'}`}
        >
            {/* Lined up with the boxes: their tops in a card, where the readable dates hang below them. */}
            <p className={`text-foreground text-sm font-medium ${compact ? 'sm:pt-2' : 'sm:pb-2'}`}>
                {term.name}
                {compact && weeksBetween(startsOn, endsOn) !== null && (
                    <span className="text-muted-foreground block text-xs font-normal">
                        About {weeksBetween(startsOn, endsOn)} weeks
                    </span>
                )}
            </p>

            <Field label="Starts on" htmlFor={`term-${term.term_id}-starts-on`} error={startError}>
                <DateEntry
                    id={`term-${term.term_id}-starts-on`}
                    value={startsOn}
                    min={orNothing(yearStartsOn)}
                    max={orNothing(endsOn) ?? orNothing(yearEndsOn)}
                    placeholder="First day"
                    hasError={Boolean(startError)}
                    readableBelow={compact}
                    onChange={(value, problem) => {
                        setTyped({ ...typed, start: problem ?? '' });
                        onChange(term.term_id, value, endsOn);
                    }}
                />
            </Field>

            <Field label="Ends on" htmlFor={`term-${term.term_id}-ends-on`} error={endError}>
                <DateEntry
                    id={`term-${term.term_id}-ends-on`}
                    value={endsOn}
                    min={orNothing(startsOn) ?? orNothing(yearStartsOn)}
                    max={orNothing(yearEndsOn)}
                    placeholder="Last day"
                    hasError={Boolean(endError)}
                    readableBelow={compact}
                    onChange={(value, problem) => {
                        setTyped({ ...typed, end: problem ?? '' });
                        onChange(term.term_id, startsOn, value);
                    }}
                />
            </Field>
        </div>
    );
}

/** Roughly how many weeks a term runs, or null until both dates are in. */
function weeksBetween(startsOn: string, endsOn: string): number | null {
    const days = (Date.parse(endsOn) - Date.parse(startsOn)) / (24 * 60 * 60 * 1000) + 1;

    return Number.isNaN(days) || days <= 0 ? null : Math.max(1, Math.round(days / 7));
}
