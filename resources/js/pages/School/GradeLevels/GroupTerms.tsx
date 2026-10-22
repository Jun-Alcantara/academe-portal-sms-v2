import { Field, Select } from '@/components/ui';
import type { GroupRow } from './gradeLevelRows';
import type { TermSetOption } from './types';

/**
 * Which terms a group runs on, said truthfully.
 *
 * A school year keeps the terms its groups started it on, so once the
 * running year has a record of this group, the choice here only reaches the
 * years after it. The running year's terms are then shown as they are, and
 * the choice is labelled for what it really changes. A group the running
 * year has no record of yet (one added here and not saved) follows its
 * choice straight away, so it keeps the plain label.
 */
export function GroupTerms({
    row,
    termSets,
    error,
    years,
    onChange,
}: {
    row: GroupRow;
    termSets: TermSetOption[];
    error?: string;
    years: { running: string | null; upcoming: string | null };
    onChange: (row: GroupRow) => void;
}) {
    const kept = termSets.find((termSet) => termSet.id === row.runningTermSetId);
    const recorded = years.running !== null && kept !== undefined;
    const id = `category-terms-${row.key}`;

    const select = (
        <Select
            id={id}
            value={row.termSetId}
            placeholder="Choose a set of terms"
            hasError={Boolean(error)}
            options={termSets.map((termSet) => ({
                value: String(termSet.id),
                label: termSet.name,
            }))}
            onChange={(event) => onChange({ ...row, termSetId: event.target.value })}
        />
    );

    if (!recorded) {
        return (
            <Field
                label="Terms it follows"
                htmlFor={id}
                required
                error={error}
                help="Every grade level in this group runs on these terms."
            >
                {select}
            </Field>
        );
    }

    return (
        <div className="space-y-4">
            <div>
                <p className="text-foreground mb-1.5 text-sm font-medium">Terms</p>
                <p className="text-foreground text-sm">
                    {years.running} (Active): <span className="font-medium">{kept.name}</span>
                </p>
            </div>

            <Field
                label={`From ${years.upcoming ?? 'the next school year'}`}
                htmlFor={id}
                required
                error={error}
                help={`Changing this never reaches ${years.running}.`}
            >
                {select}
            </Field>
        </div>
    );
}
