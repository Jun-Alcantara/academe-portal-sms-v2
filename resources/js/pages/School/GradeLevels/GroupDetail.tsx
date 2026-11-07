import type { ReactNode } from 'react';
import { Field, Input, MasterDetailPane } from '@/components/ui';
import type { GroupRow } from './levelRows';

/**
 * The right-hand half of the Grade levels screen: the open group, the terms
 * it runs on, and whatever is shown under them (its levels).
 */
export function GroupDetail({
    row,
    notice,
    terms,
    errors,
    autoFocusName,
    onChange,
    action,
    children,
}: {
    row: GroupRow;
    /** Shown above the name and terms. See TermsChangeAlert. */
    notice: ReactNode;
    /** The terms column, beside the name. See GroupTerms. */
    terms: ReactNode;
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
                {notice}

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

                    {terms}
                </div>

                {children}
            </div>
        </MasterDetailPane>
    );
}
