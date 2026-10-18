import { Button, Input, ReorderableList } from '@/components/ui';
import { PlusIcon, TrashIcon } from './icons';
import { newRow, removeRow, replaceRow, type Row } from './rows';

/**
 * A reorderable list of things that are only a name — terms, grade levels,
 * the payments a plan splits into.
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
    errorFor,
}: {
    rows: Row[];
    onChange: (rows: Row[]) => void;
    /** What the list is, for anyone not looking at the screen. */
    label: string;
    placeholder: string;
    addLabel: string;
    /** Shown when the list as a whole is the problem, e.g. it is empty. */
    error?: string;
    /**
     * Whatever the server said about one row. Without this a refused
     * save can land on a name in here and show nothing at all.
     */
    errorFor?: (index: number) => string | undefined;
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
                {(row, index) => (
                    <div className="grow">
                        <div className="flex items-center gap-1">
                        <Input
                            value={row.name}
                            placeholder={placeholder}
                            aria-label={`${label} name`}
                            hasError={Boolean(errorFor?.(index))}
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

                        {errorFor?.(index) && (
                            <p className="text-destructive mt-1 text-xs">{errorFor(index)}</p>
                        )}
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
