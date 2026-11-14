import { Alert, Card } from '@/components/ui';
import { TermDates, type TermInput } from '../SchoolYears/TermDates';

/**
 * One card per set of terms on the School year step, each term on one line,
 * with "Starts on" and "Ends on" said once at the top of the card instead of
 * on every line.
 */
export function TermDateCards({
    termSets,
    terms,
    yearStartsOn,
    yearEndsOn,
    errors,
    onChange,
}: {
    termSets: { id: number; name: string; terms: TermInput[] }[];
    /** Every term being edited, with its dates so far. */
    terms: TermInput[];
    yearStartsOn: string;
    yearEndsOn: string;
    errors: Record<string, string>;
    onChange: (termId: number, startsOn: string, endsOn: string) => void;
}) {
    const indexOf = (termId: number) => terms.findIndex((term) => term.term_id === termId);

    return (
        <div className="mt-3 space-y-3">
            {/* The term dates are redrawn from the year's, so say why they have not moved yet. */}
            {(yearStartsOn === '' || yearEndsOn === '') && (
                <Alert tone="info" title="Set SY Start and SY End first.">
                    The term dates below are then filled in for you.
                </Alert>
            )}

            {termSets.map((termSet) => (
                <Card key={termSet.id} title={termSet.name}>
                    <div
                        className="text-muted-foreground mb-2 hidden gap-3 text-xs font-medium sm:grid sm:grid-cols-[8rem_1fr_1fr]"
                        aria-hidden="true"
                    >
                        <span />
                        <span>Starts on</span>
                        <span>Ends on</span>
                    </div>

                    <div className="space-y-3">
                        {termSet.terms.map((term) => (
                            <TermDates
                                key={term.term_id}
                                term={terms[indexOf(term.term_id)] ?? term}
                                index={indexOf(term.term_id)}
                                yearStartsOn={yearStartsOn}
                                yearEndsOn={yearEndsOn}
                                errors={errors}
                                onChange={onChange}
                                compact
                            />
                        ))}
                    </div>
                </Card>
            ))}
        </div>
    );
}
