import { Button, Input, ReorderableList } from '@/components/ui';
import { PlusIcon, TrashIcon } from './icons';
import { newRow, removeRow, replaceRow, type Row } from './rows';

/**
 * A reorderable list of things that are only a name — terms, grade levels.
 *
 * Flat rows on purpose. These always sit inside a card, and giving each one
 * its own ring around an input that already has a ring stacks three surfaces
 * where one would do.
 */
export function NameRows({
    rows,
    onChange,
    label,
    placeholder,
    addLabel,
    error,
}: {
    rows: Row[];
    onChange: (rows: Row[]) => void;
    /** What the list is, for anyone not looking at the screen. */
    label: string;
    placeholder: string;
    addLabel: string;
    /** Shown when the list as a whole is the problem, e.g. it is empty. */
    error?: string;
}) {
    return (
        <div>
            <ReorderableList
                items={rows}
                itemKey={(row) => row.key}
                onReorder={onChange}
                label={label}
                tone="flat"
            >
                {(row) => (
                    <div className="flex grow items-center gap-1">
                        <Input
                            value={row.name}
                            placeholder={placeholder}
                            aria-label={`${label} name`}
                            onChange={(event) =>
                                onChange(replaceRow(rows, { ...row, name: event.target.value }))
                            }
                        />
                        {/* Wrapped because the input beside it is full-width
                            and would otherwise squeeze the button thin. */}
                        <span className="shrink-0">
                            <Button
                                type="button"
                                variant="ghost-destructive"
                                size="sm"
                                iconOnly
                                aria-label={`Remove ${row.name.trim() === '' ? 'this row' : row.name}`}
                                onClick={() => onChange(removeRow(rows, row.key))}
                            >
                                <TrashIcon />
                            </Button>
                        </span>
                    </div>
                )}
            </ReorderableList>

            {error && <p className="text-destructive mt-2 text-xs">{error}</p>}

            <div className="mt-1.5">
                <Button
                    type="button"
                    variant="ghost-primary"
                    size="sm"
                    onClick={() => onChange([...rows, newRow()])}
                >
                    <PlusIcon />
                    {addLabel}
                </Button>
            </div>
        </div>
    );
}
