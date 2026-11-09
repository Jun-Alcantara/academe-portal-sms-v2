import { Badge, MasterDetailPane } from '@/components/ui';
import type { GradeLevelProp } from './types';

/**
 * The left-hand half of the schedule of fees: every grade level the
 * school teaches, and how much each one has been given.
 *
 * In teaching order, not A to Z. "Grade 10" sorts before "Grade 2" in an
 * alphabet and nobody reads a list of grade levels that way.
 *
 * Saying which ones are still empty is most of why this list is here.
 * Nothing in fee setup depends on a grade level paying for anything, but
 * enrollment will, and a level nobody has filled in is far easier to
 * notice now than on the day a family is standing at the counter.
 */
export function GradeLevelPriceList({
    levels,
    paysForCount,
    isPriced,
    selectedId,
    isDirty,
    onSelect,
}: {
    levels: GradeLevelProp[];
    /** How many things this level is charged for. */
    paysForCount: (gradeLevelId: number) => number;
    /** Whether anything on this level's list has a price yet. */
    isPriced: (gradeLevelId: number) => boolean;
    selectedId: number | null;
    isDirty: (gradeLevelId: number) => boolean;
    onSelect: (gradeLevelId: number) => void;
}) {
    return (
        <MasterDetailPane title="Grade levels">
            {levels.length === 0 ? (
                <p className="text-muted-foreground py-2 text-sm">
                    No grade levels yet. Add them in school setup, and they will show up here to be
                    priced.
                </p>
            ) : (
                /* Only the list scrolls. A school teaching Kinder through
                   Grade 12 is a long list, and the buttons above the card
                   have to stay reachable at any length. */
                <ul
                    className="scrollbar-slim -me-2 max-h-[min(60vh,34rem)] space-y-0.5 overflow-y-auto pe-2"
                    aria-label="Grade levels"
                >
                    {levels.map((level) => (
                        <li key={level.id}>
                            <LevelSummary
                                name={level.name}
                                paysFor={paysForCount(level.id)}
                                priced={isPriced(level.id)}
                                dirty={isDirty(level.id)}
                                selected={level.id === selectedId}
                                archived={level.archived}
                                onSelect={() => onSelect(level.id)}
                            />
                        </li>
                    ))}
                </ul>
            )}
        </MasterDetailPane>
    );
}

/**
 * One grade level. A button, not a heading: picking it is all it does,
 * and whichever is picked fills the table beside it.
 */
function LevelSummary({
    name,
    paysFor,
    priced,
    dirty,
    selected,
    archived,
    onSelect,
}: {
    name: string;
    paysFor: number;
    priced: boolean;
    dirty: boolean;
    selected: boolean;
    archived: boolean;
    onSelect: () => void;
}) {
    return (
        <button
            type="button"
            onClick={onSelect}
            aria-current={selected ? 'true' : undefined}
            className={[
                'focus-visible:ring-ring block w-full rounded-lg px-2 py-1.5 text-start transition-colors',
                'focus-visible:ring-2 focus-visible:outline-none',
                selected ? 'bg-primary/20 font-semibold' : 'hover:bg-muted-hover',
            ].join(' ')}
        >
            <span className="text-foreground block truncate text-sm">{name}</span>
            <span className="text-muted-foreground block truncate text-xs">
                {summarise(paysFor, priced)}
            </span>

            {/* One Save writes every grade level at once, and all but one
                of them is off screen while it does. So this is where a
                level says it is waiting. On its own line, so it never
                squeezes the name. */}
            {dirty && (
                <span className="mt-1 block">
                    <Badge tone="warning">Not saved</Badge>
                </span>
            )}

            {archived && (
                <span className="mt-1 block">
                    <Badge tone="neutral">Archived</Badge>
                </span>
            )}
        </button>
    );
}

/**
 * The one line under the name.
 *
 * A short list is not a wrong one (a grade level that pays for three
 * things pays for three things), so the only state called out is having
 * no price anywhere, which is far more likely to have been forgotten than
 * decided. A list of rows with every box blank is just as unpriced as an
 * empty one. Blanks beside a typed price are never called out: a blank
 * is a decision, not an omission.
 */
function summarise(paysFor: number, priced: boolean): string {
    return priced ? `Pays for ${paysFor}` : 'Not priced yet';
}
