import { Button, Field, Input, MasterDetailPane, TermRibbon } from '@/components/ui';
import { TrashIcon } from '../icons';
import { NameRows } from '../NameRows';
import type { Row } from '../rows';

export interface TermSetRow extends Row {
    terms: Row[];
}

/**
 * The right-hand half of the Terms step: the set of terms being worked on.
 *
 * A name and a list, and nothing boxed inside anything. The whole point of
 * putting the sets down the left is that this side never has to nest.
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
        <MasterDetailPane
            title={row.name.trim() === '' ? 'New set of terms' : row.name}
            actions={
                <Button type="button" variant="ghost-destructive" size="sm" onClick={onRemove}>
                    <TrashIcon />
                    Remove this set
                </Button>
            }
        >
            <div className="space-y-6">
                <Field
                    label="Name"
                    htmlFor={`term-set-${row.key}`}
                    required
                    error={field('name')}
                    help="What your school calls this way of splitting the year, such as Quarters, Semesters or Trimesters."
                >
                    {/* No placeholder. An example name sitting in an empty
                        box reads as a name already entered, and the one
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
                    <p className="text-foreground text-sm font-medium">Terms</p>
                    <p className="text-muted-foreground mt-1.5 mb-2 text-xs">
                        In the order they run. Dates come two steps from now.
                    </p>
                    <div className="mb-3">
                        <TermRibbon
                            label={`${row.name.trim() || 'This set'} as a year`}
                            terms={row.terms.map((term) => term.name)}
                        />
                    </div>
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
        </MasterDetailPane>
    );
}
