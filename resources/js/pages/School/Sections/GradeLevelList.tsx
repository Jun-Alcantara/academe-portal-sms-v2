import { MasterDetailPane } from '@/components/ui';
import type { SectionRowState } from './rows';
import type { GradeLevel } from './types';

/**
 * The left-hand half of the Sections screen: every grade level in use, in
 * grade order, each saying how many sections it has.
 *
 * Only one grade level's sections are open at a time, and one Save writes
 * them all, so the list is where a level says it has changes waiting or
 * was refused.
 */
export function GradeLevelList({
    gradeLevels,
    rowsOf,
    openId,
    isChanged,
    hasError,
    onOpen,
}: {
    gradeLevels: GradeLevel[];
    rowsOf: (levelId: number) => SectionRowState[];
    openId: number | null;
    isChanged: (levelId: number) => boolean;
    hasError: (levelId: number) => boolean;
    onOpen: (levelId: number) => void;
}) {
    return (
        <MasterDetailPane title="Grade levels">
            {/* A school can teach a dozen grade levels or more. Only the list
                scrolls, so the open level's sections stay beside it. */}
            <ul
                className="scrollbar-slim -me-2 max-h-[min(60vh,34rem)] space-y-0.5 overflow-y-auto pe-2"
                aria-label="Grade levels"
            >
                {gradeLevels.map((level) => {
                    const open = level.id === openId;

                    return (
                        <li key={level.id}>
                            <button
                                type="button"
                                onClick={() => onOpen(level.id)}
                                aria-current={open ? 'true' : undefined}
                                className={[
                                    'focus-visible:ring-ring block w-full rounded-lg px-2 py-1.5 text-start transition-colors',
                                    'focus-visible:ring-2 focus-visible:outline-none',
                                    open ? 'bg-primary/20 font-semibold' : 'hover:bg-muted-hover',
                                ].join(' ')}
                            >
                                <span className="text-foreground block truncate text-sm">
                                    {level.name}
                                    {hasError(level.id) && (
                                        <span className="text-destructive ms-1">•</span>
                                    )}
                                </span>
                                <span className="text-muted-foreground block truncate text-xs font-normal">
                                    {summary(rowsOf(level.id))}
                                    {isChanged(level.id) && ' · not saved'}
                                </span>
                            </button>
                        </li>
                    );
                })}
            </ul>
        </MasterDetailPane>
    );
}

/** How many sections the level will have once saved. An unticked copy will not be made. */
function summary(rows: SectionRowState[]): string {
    const count = rows.filter((row) => !row.offered || row.ticked).length;

    if (count === 0) {
        return 'No sections yet';
    }

    return count === 1 ? '1 section' : `${count} sections`;
}
