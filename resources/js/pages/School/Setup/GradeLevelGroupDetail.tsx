import { Button, Field, Input, MasterDetailPane, Select } from '@/components/ui';
import { TrashIcon } from '../icons';
import { NameRows } from '../NameRows';
import type { Row } from '../rows';

export interface CategoryRow extends Row {
    /** Empty until the admin says which terms the group follows. */
    termSetId: string;
    gradeLevels: Row[];
}

/**
 * The right-hand half of the Grade levels step: the group being worked on,
 * its terms, and the levels inside it in the order students move through.
 */
export function GradeLevelGroupDetail({
    row,
    index,
    termSets,
    errors,
    autoFocusName,
    onChange,
    onRemove,
}: {
    row: CategoryRow;
    /** Its place in the submitted list, which is how errors are keyed. */
    index: number;
    termSets: { id: number; name: string }[];
    errors: Record<string, string>;
    /** Set for a group that was just added, so the cursor lands in the name. */
    autoFocusName: boolean;
    onChange: (row: CategoryRow) => void;
    onRemove: () => void;
}) {
    const field = (name: string) => errors[`categories.${index}.${name}`];

    return (
        <MasterDetailPane
            title={row.name.trim() === '' ? 'New group' : row.name}
            actions={
                <Button type="button" variant="ghost-destructive" size="sm" onClick={onRemove}>
                    <TrashIcon />
                    Remove this group
                </Button>
            }
        >
            <div className="space-y-6">
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field
                        label="Group name"
                        htmlFor={`category-${row.key}`}
                        required
                        error={field('name')}
                    >
                        {/* No placeholder: an example name in an empty box
                            reads as a name already entered. */}
                        <Input
                            id={`category-${row.key}`}
                            value={row.name}
                            autoFocus={autoFocusName}
                            hasError={Boolean(field('name'))}
                            onChange={(event) => onChange({ ...row, name: event.target.value })}
                        />
                    </Field>

                    <Field
                        label="Terms it follows"
                        htmlFor={`category-terms-${row.key}`}
                        required
                        error={field('term_set_id')}
                        help="Every grade level in this group runs on these terms."
                    >
                        <Select
                            id={`category-terms-${row.key}`}
                            value={row.termSetId}
                            placeholder="Choose a set of terms"
                            hasError={Boolean(field('term_set_id'))}
                            options={termSets.map((termSet) => ({
                                value: String(termSet.id),
                                label: termSet.name,
                            }))}
                            onChange={(event) => onChange({ ...row, termSetId: event.target.value })}
                        />
                    </Field>
                </div>

                <div>
                    <p className="text-foreground text-sm font-medium">Grade levels</p>
                    <p className="text-muted-foreground mt-1.5 mb-2 text-xs">
                        Lowest at the top. Drag them, or use the arrow keys on a row&rsquo;s grip.
                    </p>
                    <NameRows
                        rows={row.gradeLevels}
                        onChange={(gradeLevels) => onChange({ ...row, gradeLevels })}
                        label="Grade levels"
                        placeholder="Grade level name"
                        addLabel="Add a grade level"
                        error={field('grade_levels')}
                        errorFor={(at) => field(`grade_levels.${at}.name`)}
                    />
                </div>
            </div>
        </MasterDetailPane>
    );
}
