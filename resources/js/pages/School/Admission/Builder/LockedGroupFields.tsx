import { Badge, MasterDetailPane } from '@/components/ui';
import { TYPE_LABELS, type PictureGroup } from './types';

/**
 * "Applying for", shown but not editable. Its four questions decide which
 * grade levels, plans and prices a parent sees, so a school cannot rename,
 * reorder or add to them. LRN and other questions of the school's own
 * belong in the other groups.
 */
export function LockedGroupFields({ group }: { group: PictureGroup }) {
    return (
        <MasterDetailPane title={group.label}>
            <p className="text-muted-foreground mb-4 text-sm">
                These questions decide what a parent is offered, so they are always asked, in this
                order, and cannot be changed. Add your own questions to the other groups.
            </p>

            <ul className="divide-card-divider divide-y">
                {group.fields.map((field) => (
                    <li key={field.key} className="flex items-center justify-between gap-3 py-2.5">
                        <span className="text-foreground min-w-0 truncate text-sm">
                            {field.label}
                        </span>
                        <Badge>{TYPE_LABELS[field.type] ?? field.type}</Badge>
                    </li>
                ))}
            </ul>
        </MasterDetailPane>
    );
}
