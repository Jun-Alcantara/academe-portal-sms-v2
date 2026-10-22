import { Button, Input } from '@/components/ui';
import { TrashIcon } from '../icons';
import type { Row } from '../rows';

/**
 * One section of one grade level, by name.
 *
 * No drag handle. Sections have no order of their own, so a drag would
 * quietly undo itself on the next visit; they are listed as they were made.
 */
export function SectionRow({
    row,
    levelName,
    error,
    onChange,
    onRemove,
}: {
    row: Row;
    levelName: string;
    /** Whatever the server said about this row on the last save. */
    error?: string;
    onChange: (name: string) => void;
    onRemove: () => void;
}) {
    return (
        <div>
            <div className="flex items-center gap-1">
                <Input
                    value={row.name}
                    placeholder="Rizal"
                    aria-label={`Section of ${levelName} name`}
                    hasError={Boolean(error)}
                    onChange={(event) => onChange(event.target.value)}
                />
                {/* Wrapped because the input beside it is full-width and
                    would otherwise squeeze the button thin. */}
                <span className="shrink-0">
                    <Button
                        type="button"
                        variant="ghost-destructive"
                        size="sm"
                        iconOnly
                        aria-label={`Remove ${row.name.trim() === '' ? 'this section' : row.name}`}
                        onClick={onRemove}
                    >
                        <TrashIcon />
                    </Button>
                </span>
            </div>

            {error && <p className="text-destructive mt-1 text-xs">{error}</p>}
        </div>
    );
}
