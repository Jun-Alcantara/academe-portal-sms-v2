import type { ReactNode } from 'react';
import { Field, Input, MasterDetailPane, Select } from '@/components/ui';
import type { GroupRow } from './gradeLevelRows';
import type { TermSetOption } from './types';

/**
 * The right-hand half of the Grade levels screen: the open group, the terms
 * it follows, and whatever is shown under them (its levels, and any note
 * about what a change would reach).
 */
export function GroupDetail({
    row,
    termSets,
    errors,
    autoFocusName,
    onChange,
    action,
    children,
}: {
    row: GroupRow;
    termSets: TermSetOption[];
    /** Only this group's own errors: `name` and `term_set_id`. */
    errors: Record<string, string>;
    /** Set for a group that was just added, so the cursor lands in the name. */
    autoFocusName: boolean;
    onChange: (row: GroupRow) => void;
    /**
     * Shown at the top of the pane: removing a group added here, or
     * archiving a saved one, which this screen never deletes.
     */
    action: ReactNode;
    children: ReactNode;
}) {
    return (
        <MasterDetailPane title={row.name.trim() === '' ? 'New group' : row.name} actions={action}>
            <div className="space-y-6">
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field
                        label="Group name"
                        htmlFor={`category-${row.key}`}
                        required
                        error={errors.name}
                    >
                        <Input
                            id={`category-${row.key}`}
                            value={row.name}
                            autoFocus={autoFocusName}
                            hasError={Boolean(errors.name)}
                            onChange={(event) => onChange({ ...row, name: event.target.value })}
                        />
                    </Field>

                    <Field
                        label="Terms it follows"
                        htmlFor={`category-terms-${row.key}`}
                        required
                        error={errors.term_set_id}
                        help="Every grade level in this group runs on these terms."
                    >
                        <Select
                            id={`category-terms-${row.key}`}
                            value={row.termSetId}
                            placeholder="Choose a set of terms"
                            hasError={Boolean(errors.term_set_id)}
                            options={termSets.map((termSet) => ({
                                value: String(termSet.id),
                                label: termSet.name,
                            }))}
                            onChange={(event) => onChange({ ...row, termSetId: event.target.value })}
                        />
                    </Field>
                </div>

                {children}
            </div>
        </MasterDetailPane>
    );
}
