import type { ReactNode } from 'react';
import { Button, Input, Select } from '@/components/ui';
import { TrashIcon } from '../icons';
import type { LevelRow } from './gradeLevelRows';

/**
 * One grade level in a group: its place in the whole order, its name, and a
 * Move to picker that is the only way to put it under another group.
 *
 * The picker is a native select on purpose. Dragging between groups would
 * need both groups on screen, and a touch screen cannot drag at all.
 */
export function GradeLevelRow({
    level,
    number,
    moveOptions,
    status,
    onChange,
    onMove,
    onRemove,
}: {
    level: LevelRow;
    /** Its place in the whole order, 1 to n across every group. */
    number: number;
    /** The other groups it can go to. Empty when there is nowhere else. */
    moveOptions: { value: string; label: string }[];
    /** A problem with this row, or a warning about moving it. */
    status?: ReactNode;
    onChange: (level: LevelRow) => void;
    onMove: (targetKey: string) => void;
    /** Left off for a saved level, which this screen never deletes. */
    onRemove?: () => void;
}) {
    const name = level.name.trim() === '' ? 'this grade level' : level.name;

    return (
        <div>
            <div className="flex items-center gap-2">
                <span className="text-muted-foreground w-6 shrink-0 text-end text-xs tabular-nums">
                    {number}
                </span>

                <Input
                    value={level.name}
                    placeholder="Grade 1"
                    aria-label="Grade level name"
                    onChange={(event) => onChange({ ...level, name: event.target.value })}
                />

                {moveOptions.length > 0 && (
                    <div className="w-40 shrink-0">
                        <Select
                            value=""
                            placeholder="Move to…"
                            aria-label={`Move ${name} to another group`}
                            options={moveOptions}
                            onChange={(event) => onMove(event.target.value)}
                        />
                    </div>
                )}

                {onRemove && (
                    <span className="shrink-0">
                        <Button
                            type="button"
                            variant="ghost-destructive"
                            size="sm"
                            iconOnly
                            aria-label={`Remove ${name}`}
                            onClick={onRemove}
                        >
                            <TrashIcon />
                        </Button>
                    </span>
                )}
            </div>

            {status && <div className="mt-1.5 ps-8">{status}</div>}
        </div>
    );
}
