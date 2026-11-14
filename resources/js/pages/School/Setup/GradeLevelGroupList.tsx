import { Badge, Button, MasterDetailPane, ReorderableList } from '@/components/ui';
import type { CategoryRow } from './GradeLevelGroupDetail';
import { PlusIcon } from '../icons';

/**
 * The left-hand half of the Grade levels step: every group, in the order
 * students move through them.
 */
export function GradeLevelGroupList<T extends CategoryRow>({
    rows,
    selectedKey,
    errors,
    onReorder,
    onSelect,
    onAdd,
}: {
    rows: T[];
    selectedKey: string | null;
    errors: Record<string, string>;
    onReorder: (rows: T[]) => void;
    onSelect: (key: string) => void;
    /**
     * Left off on the Grade levels screen after setup, which keeps its Add
     * button above the card with the other screens' Add buttons.
     */
    onAdd?: () => void;
}) {
    return (
        <MasterDetailPane title="Groups">
            <ReorderableList
                items={rows}
                itemKey={(row) => row.key}
                onReorder={onReorder}
                label="Grade level groups"
                isSelected={(row) => row.key === selectedKey}
                tone="flat"
            >
                {(row, index) => (
                    <GroupSummary
                        row={row}
                        hasError={Object.keys(errors).some((key) => key.startsWith(`categories.${index}.`))}
                        selected={row.key === selectedKey}
                        onSelect={() => onSelect(row.key)}
                    />
                )}
            </ReorderableList>

            {onAdd && (
                <div className="mt-1.5">
                    <Button type="button" variant="ghost-primary" size="sm" onClick={onAdd}>
                        <PlusIcon />
                        Add a group
                    </Button>
                </div>
            )}
        </MasterDetailPane>
    );
}

/**
 * One row of the list: the group, and the stretch of levels it covers.
 *
 * The range matters here in a way a count would not. Editing happens one
 * group at a time, so this is what keeps the whole sequence (Grade 6 into
 * Grade 7) readable without opening each group in turn.
 */
function GroupSummary({
    row,
    hasError,
    selected,
    onSelect,
}: {
    row: CategoryRow;
    hasError: boolean;
    selected: boolean;
    onSelect: () => void;
}) {
    return (
        <button
            type="button"
            onClick={onSelect}
            aria-current={selected ? 'true' : undefined}
            className="focus-visible:ring-ring -my-1 -me-1.5 block w-[calc(100%+0.375rem)] rounded py-2 pe-1.5 text-start focus-visible:ring-2 focus-visible:outline-none"
        >
            <span className="text-foreground block truncate text-sm">
                {row.name.trim() === '' ? 'New group' : row.name}
            </span>
            <span className="text-muted-foreground block truncate text-xs">{range(row)}</span>
            {/* Errors live on the panel, which may be showing another group
                entirely, so the list says plainly which one to open. */}
            {hasError && (
                <span className="mt-1 block">
                    <Badge tone="error">Needs attention</Badge>
                </span>
            )}
        </button>
    );
}

function range(row: CategoryRow): string {
    const named = row.gradeLevels.map((level) => level.name.trim()).filter((name) => name !== '');

    if (named.length === 0) {
        return 'No grade levels yet';
    }

    if (named.length === 1) {
        return named[0];
    }

    return `${named[0]} → ${named[named.length - 1]}`;
}
