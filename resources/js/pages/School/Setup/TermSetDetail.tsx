import { Button, Card, Field, Input } from '@/components/ui';
import { NameRows } from './NameRows';
import type { Row } from './rows';

export interface TermSetRow extends Row {
    terms: Row[];
}

/**
 * The right-hand half of the Terms step: the set of terms being worked on.
 *
 * One card, holding a name and a list. The whole point of putting the sets
 * down the left is that this side never has to nest anything.
 */
export function TermSetDetail({
    row,
    index,
    errors,
    autoFocusName,
    onChange,
    onRemove,
}: {
    row: TermSetRow;
    /** Its place in the submitted list, which is how errors are keyed. */
    index: number;
    errors: Record<string, string>;
    /** Set for a set that was just added, so the cursor lands in the name. */
    autoFocusName: boolean;
    onChange: (row: TermSetRow) => void;
    onRemove: () => void;
}) {
    const field = (name: string) => errors[`term_sets.${index}.${name}`];

    return (
        <Card
            title={row.name.trim() === '' ? 'New set of terms' : row.name}
            actions={
                <Button type="button" variant="ghost" size="sm" onClick={onRemove}>
                    Remove this set
                </Button>
            }
        >
            <div className="space-y-5">
                <Field
                    label="Name"
                    htmlFor={`term-set-${row.key}`}
                    required
                    error={field('name')}
                    help="What your school calls this way of splitting the year — Quarters, Semesters, Trimesters."
                >
                    {/* No placeholder. An example name sitting in an empty
                        box reads as a name already entered — and the one
                        moment this field is empty is the one moment that
                        matters. The help text below carries the example. */}
                    <Input
                        id={`term-set-${row.key}`}
                        value={row.name}
                        autoFocus={autoFocusName}
                        hasError={Boolean(field('name'))}
                        onChange={(event) => onChange({ ...row, name: event.target.value })}
                    />
                </Field>

                <div>
                    <p className="text-foreground mb-1.5 text-sm font-medium">Terms</p>
                    <p className="text-muted-foreground mb-2.5 text-xs">
                        In the order they run. No dates yet — those belong to a school year, and
                        you set them two steps from now.
                    </p>
                    <NameRows
                        rows={row.terms}
                        onChange={(terms) => onChange({ ...row, terms })}
                        label="Terms"
                        placeholder="Q1"
                        addLabel="Add a term"
                        error={field('terms')}
                    />
                </div>
            </div>
        </Card>
    );
}
