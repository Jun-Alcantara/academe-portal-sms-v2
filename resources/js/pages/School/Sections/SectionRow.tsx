import { Button, Checkbox, Input } from '@/components/ui';
import { TrashIcon } from '../icons';
import { AdviserSelect } from './AdviserSelect';
import type { SectionRowState } from './rows';
import type { AdviserOption } from './types';

/**
 * The widths of a row's boxes, shared with the column names above the rows
 * so the two line up: the name takes what is left, the adviser a fixed
 * share, the seats a short box, then room for the remove button. A copied
 * row's tick box sits in front of the name, inside the first column.
 */
export const SECTION_COLUMNS = 'sm:grid-cols-[minmax(0,1fr)_14rem_6rem_2rem] sm:gap-2';

/**
 * One section of one grade level: its name, its adviser and its seats.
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
    const named = row.name.trim() === '' ? 'this section' : row.name;

    return (
        <div className={row.ticked ? undefined : 'opacity-50'}>
            <div className={`grid grid-cols-[minmax(0,1fr)_6rem_2rem] items-center gap-2 ${SECTION_COLUMNS}`}>
                <div className="col-span-3 flex min-w-0 items-center gap-2 sm:col-span-1">
                    {row.offered && (
                        <Checkbox
                            id={`copy-${row.key}`}
                            checked={row.ticked}
                            title={`Tick to copy ${named}, untick to leave it out`}
                            label={<span className="sr-only">Copy {named}</span>}
                            onChange={(event) => onChange({ ...row, ticked: event.target.checked })}
                        />
                    )}
                    <div className="min-w-0 flex-1">
                        <Input
                            value={row.name}
                            placeholder="Section name"
                            aria-label={`Section of ${levelName} name`}
                            hasError={Boolean(error)}
                            onChange={(event) => onChange({ ...row, name: event.target.value })}
                        />
                    </div>
                </div>

                <AdviserSelect
                    value={row.adviserId}
                    saved={row.savedAdviser}
                    advisers={advisers}
                    sectionName={row.name}
                    onChange={(adviserId) => onChange({ ...row, adviserId })}
                />

                <Input
                    type="number"
                    inputMode="numeric"
                    min={1}
                    max={999}
                    step={1}
                    value={row.seats}
                    placeholder="No limit"
                    aria-label={`Seats in ${named}`}
                    onChange={(event) => onChange({ ...row, seats: event.target.value })}
                />

                <Button
                    type="button"
                    variant="ghost-destructive"
                    size="sm"
                    iconOnly
                    aria-label={`Remove ${named}`}
                    onClick={onRemove}
                >
                    <TrashIcon />
                </Button>
            </div>

            {error && <p className="text-destructive mt-1 text-xs">{error}</p>}
        </div>
    );
}
