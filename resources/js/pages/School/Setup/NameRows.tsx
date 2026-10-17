import { Button, Input, ReorderableList } from '@/components/ui';
import { newRow, removeRow, replaceRow, type Row } from './rows';

/**
 * A reorderable list of things that are only a name — terms, grade levels.
 *
 * Both steps that build one of these need exactly this, so it lives in one
 * place: the order rows end up in is what gets saved, and that has to behave
 * the same way in both.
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
            <ReorderableList items={rows} itemKey={(row) => row.key} onReorder={onChange} label={label}>
                {(row) => (
                    <div className="flex items-center gap-2">
                        <Input
                            value={row.name}
                            placeholder={placeholder}
                            aria-label={`${label} name`}
                            onChange={(event) =>
                                onChange(replaceRow(rows, { ...row, name: event.target.value }))
                            }
                        />
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            onClick={() => onChange(removeRow(rows, row.key))}
                        >
                            Remove
                        </Button>
                    </div>
                )}
            </ReorderableList>

            {error && <p className="text-destructive mt-2 text-xs">{error}</p>}

            <div className="mt-2">
                <Button
                    type="button"
                    variant="secondary"
                    size="sm"
                    onClick={() => onChange([...rows, newRow()])}
                >
                    {addLabel}
                </Button>
            </div>
        </div>
    );
}
