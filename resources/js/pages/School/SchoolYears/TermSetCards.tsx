import { Card } from '@/components/ui';
import { TermDates, type TermInput } from './TermDates';
import type { TermSet } from './SchoolYearForm';

/**
 * The dates every term of a school year runs on, one card per set of terms.
 *
 * Asked once per set the grade levels actually use, so a school is never
 * made to date terms nobody teaches in — the server sends only those sets.
 */
export function TermSetCards({
    termSets,
    terms,
    yearStartsOn,
    yearEndsOn,
    errors,
    onChange,
}: {
    termSets: TermSet[];
    terms: TermInput[];
    yearStartsOn: string;
    yearEndsOn: string;
    errors: Record<string, string>;
    onChange: (termId: number, startsOn: string, endsOn: string) => void;
}) {
    const termAt = (termId: number) => terms.findIndex((term) => term.term_id === termId);

    return (
        <div className="mt-3 space-y-3">
            {termSets.map((termSet) => (
                <Card key={termSet.id} title={termSet.name}>
                    <div className="space-y-3">
                        {termSet.terms.map((term) => (
                            <TermDates
                                key={term.term_id}
                                term={terms[termAt(term.term_id)]}
                                index={termAt(term.term_id)}
                                yearStartsOn={yearStartsOn}
                                yearEndsOn={yearEndsOn}
                                errors={errors}
                                onChange={onChange}
                            />
                        ))}
                    </div>
                </Card>
            ))}
        </div>
    );
}
