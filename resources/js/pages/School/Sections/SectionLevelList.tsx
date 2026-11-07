import { MasterDetailPane } from '@/components/ui';
import type { RowsByLevel } from './rows';
import type { GradeLevel } from './types';

/**
 * The left-hand half of the Sections screen: every grade level in use, in
 * grade order, with how many sections it has.
 *
 * Only the list scrolls, so a school with every level from Kinder to
 * Grade 12 keeps the buttons above the card in reach.
 */
export function SectionLevelList({
    levels,
    rows,
    selectedId,
    hasError,
    onSelect,
}: {
    levels: GradeLevel[];
    rows: RowsByLevel;
    selectedId: number | null;
    hasError: (levelId: number) => boolean;
    onSelect: (levelId: number) => void;
}) {
    return (
        <MasterDetailPane title="Grade levels">
            <ul
                className="-me-2 max-h-[min(60vh,34rem)] space-y-0.5 overflow-y-auto pe-2"
                aria-label="Grade levels"
            >
                {levels.map((level) => {
                    const selected = level.id === selectedId;

                    return (
                        <li key={level.id}>
                            <button
                                type="button"
                                onClick={() => onSelect(level.id)}
                                aria-current={selected ? 'true' : undefined}
                                className={[
                                    'focus-visible:ring-ring block w-full rounded-lg px-2 py-1.5 text-start transition-colors',
                                    'focus-visible:ring-2 focus-visible:outline-none',
                                    selected ? 'bg-primary/20 font-semibold' : 'hover:bg-muted-hover',
                                ].join(' ')}
                            >
                                <span className="text-foreground block truncate text-sm">
                                    {level.name}
                                    {/* Errors live on the panel, which may be showing
                                        another level, so the list says where to look. */}
                                    {hasError(level.id) && (
                                        <span className="text-destructive ms-1">•</span>
                                    )}
                                </span>
                                <span className="text-muted-foreground block truncate text-xs">
                                    {count(rows[level.id]?.length ?? 0)}
                                </span>
                            </button>
                        </li>
                    );
                })}
            </ul>
        </MasterDetailPane>
    );
}

function count(sections: number): string {
    if (sections === 0) {
        return 'No sections yet';
    }

    return `${sections} ${sections === 1 ? 'section' : 'sections'}`;
}
