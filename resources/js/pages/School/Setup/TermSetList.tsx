import { Badge, Button, MasterDetailPane, ReorderableList } from '@/components/ui';
import { PlusIcon } from '../icons';
import type { TermSetRow } from './TermSetDetail';

/** The left-hand half of the Terms step: every set of terms the school uses. */
export function TermSetList({
    rows,
    selectedKey,
    errors,
    onReorder,
    onSelect,
    onAdd,
}: {
    rows: TermSetRow[];
    selectedKey: string | null;
    errors: Record<string, string>;
    onReorder: (rows: TermSetRow[]) => void;
    onSelect: (key: string) => void;
    onAdd: () => void;
}) {
    return (
        <MasterDetailPane title="Sets of terms">
            <ReorderableList
                items={rows}
                itemKey={(row) => row.key}
                onReorder={onReorder}
                label="Sets of terms"
                isSelected={(row) => row.key === selectedKey}
                tone="flat"
            >
                {(row, index) => (
                    <TermSetSummary
                        row={row}
                        hasError={Object.keys(errors).some((key) => key.startsWith(`term_sets.${index}.`))}
                        selected={row.key === selectedKey}
                        onSelect={() => onSelect(row.key)}
                    />
                )}
            </ReorderableList>

            <div className="mt-1.5">
                <Button type="button" variant="ghost-primary" size="sm" onClick={onAdd}>
                    <PlusIcon />
                    Add a set of terms
                </Button>
            </div>
        </MasterDetailPane>
    );
}

/**
 * One row of the list. A button, not a heading: picking it is the only thing
 * it does, and whichever is picked fills the panel beside it.
 */
function TermSetSummary({
    row,
    hasError,
    selected,
    onSelect,
}: {
    row: TermSetRow;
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
                {row.name.trim() === '' ? 'New set of terms' : row.name}
            </span>
            <span className="text-muted-foreground block text-xs">
                {row.terms.length} {row.terms.length === 1 ? 'term' : 'terms'}
            </span>
            {/* Errors live on the panel, which may be showing another set
                entirely, so the list says plainly which one to open. */}
            {hasError && (
                <span className="mt-1 block">
                    <Badge tone="error">Needs attention</Badge>
                </span>
            )}
        </button>
    );
}
