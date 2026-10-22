import { Button, Input } from '@/components/ui';
import { TrashIcon } from '../icons';
import { AdviserSelect } from './AdviserSelect';
import type { SectionRowState } from './rows';
import type { AdviserOption } from './types';

/**
 * One section of one grade level, by name and adviser.
 *
 * No drag handle. Sections have no order of their own, so a drag would
 * quietly undo itself on the next visit; they are listed as they were made.
 */
export function SectionRow({
    row,
    levelName,
    advisers,
    error,
    onChange,
    onRemove,
}: {
    row: SectionRowState;
    levelName: string;
    advisers: AdviserOption[];
    /** Whatever the server said about this row on the last save. */
    error?: string;
    onChange: (row: SectionRowState) => void;
    onRemove: () => void;
}) {
    return (
        <div>
            <div className="flex flex-wrap items-center gap-2 sm:flex-nowrap sm:gap-1">
                <div className="min-w-0 flex-1 basis-full sm:basis-0">
                    <Input
                        value={row.name}
                        placeholder="Rizal"
                        aria-label={`Section of ${levelName} name`}
                        hasError={Boolean(error)}
                        onChange={(event) => onChange({ ...row, name: event.target.value })}
                    />
                </div>
                <div className="min-w-0 flex-1 sm:flex-none sm:basis-60">
                    <AdviserSelect
                        value={row.adviserId}
                        saved={row.savedAdviser}
                        advisers={advisers}
                        sectionName={row.name}
                        onChange={(adviserId) => onChange({ ...row, adviserId })}
                    />
                </div>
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
