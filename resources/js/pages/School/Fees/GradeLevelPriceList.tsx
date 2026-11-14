import type { ReactNode } from 'react';
import { Badge, MasterDetailPane } from '@/components/ui';
import type { GradeLevelProp } from './types';

/**
 * The left-hand half of the schedule of fees: the education levels, such
 * as Elementary, each opening the fees every grade level in it pays.
 *
 * Grade levels are not listed by default. Most schools charge a whole
 * education level the same, and a list of thirteen grade levels made
 * that look like thirteen jobs. A grade level shows under its education
 * level only once it has fees of its own, or once it is picked to be
 * given some (the footer's "Add Grade Specific Fee").
 *
 * In teaching order, not A to Z. "Grade 10" sorts before "Grade 2" in an
 * alphabet and nobody reads a list of grade levels that way.
 */
export function GradeLevelPriceList({
    levels,
    isShown,
    paysForCount,
    isPriced,
    selectedId,
    isDirty,
    onSelect,
    wholeGroup,
    footer,
}: {
    levels: GradeLevelProp[];
    /** Whether this grade level is listed under its education level. */
    isShown: (gradeLevelId: number) => boolean;
    /** How many things this level is charged for. */
    paysForCount: (gradeLevelId: number) => number;
    /** Whether anything on this level's list has a price yet. */
    isPriced: (gradeLevelId: number) => boolean;
    selectedId: number | null;
    isDirty: (gradeLevelId: number) => boolean;
    onSelect: (gradeLevelId: number) => void;
    /** The fees a whole education level pays, picked from its heading. */
    wholeGroup: {
        /** Whether this group has a list of its own to set. */
        has: (groupId: number) => boolean;
        selectedId: number | null;
        paysForCount: (groupId: number) => number;
        isDirty: (groupId: number) => boolean;
        onSelect: (groupId: number) => void;
    };
    /** Under the list, such as the button that adds a grade level to it. */
    footer?: ReactNode;
}) {
    const groups = inGroups(levels)
        .map((group) => ({ ...group, shown: group.levels.filter((level) => isShown(level.id)) }))
        .filter((group) => (group.id !== null && wholeGroup.has(group.id)) || group.shown.length > 0);

    return (
        <MasterDetailPane title="Education levels">
            {levels.length === 0 ? (
                <p className="text-muted-foreground py-2 text-sm">
                    No grade levels yet. Add them in school setup, and they will show up here to be
                    priced.
                </p>
            ) : (
                /* Shown in full, with no scroll of its own: the price table
                   beside it is usually the taller of the two. */
                <div className="divide-card-divider divide-y">
                    {groups.map((group) => (
                        <div key={group.key} className="py-3 first:pt-0 last:pb-0">
                            {group.name &&
                                (group.id !== null && wholeGroup.has(group.id) ? (
                                    <GroupSummary
                                        name={group.name}
                                        levelCount={group.levels.length}
                                        paysFor={wholeGroup.paysForCount(group.id)}
                                        dirty={wholeGroup.isDirty(group.id)}
                                        selected={wholeGroup.selectedId === group.id}
                                        onSelect={() => group.id !== null && wholeGroup.onSelect(group.id)}
                                    />
                                ) : (
                                    <p className="flex items-center justify-between gap-2 px-2">
                                        <GroupName name={group.name} levelCount={group.levels.length} />
                                    </p>
                                ))}

                            {group.shown.length > 0 && (
                                <ul
                                    className="border-special-label/30 ms-2 mt-1.5 space-y-0.5 border-s-2 ps-2"
                                    aria-label={`${group.name ?? 'Grade levels'} with fees of their own`}
                                >
                                    {group.shown.map((level) => (
                                        <li key={level.id}>
                                            <LevelSummary
                                                name={level.name}
                                                paysFor={paysForCount(level.id)}
                                                priced={isPriced(level.id)}
                                                dirty={isDirty(level.id)}
                                                selected={wholeGroup.selectedId === null && level.id === selectedId}
                                                archived={level.archived}
                                                onSelect={() => onSelect(level.id)}
                                            />
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>
                    ))}
                </div>
            )}

            {footer && <div className="border-card-divider mt-3 border-t pt-3">{footer}</div>}
        </MasterDetailPane>
    );
}

/**
 * The levels cut into their groups, such as Kindergarten and Elementary.
 * They arrive in teaching order, so each group is a run of neighbours.
 */
function inGroups(
    levels: GradeLevelProp[],
): { key: string; id: number | null; name: string | null; levels: GradeLevelProp[] }[] {
    const groups: { key: string; id: number | null; name: string | null; levels: GradeLevelProp[] }[] = [];

    for (const level of levels) {
        const last = groups.at(-1);

        if (last && last.name === level.group) {
            last.levels.push(level);
        } else {
            groups.push({
                key: `${groups.length}-${level.group}`,
                id: level.groupId,
                name: level.group,
                levels: [level],
            });
        }
    }

    return groups;
}

/** A group's name in the label blue, with how many levels sit under it. */
function GroupName({ name, levelCount }: { name: string; levelCount: number }) {
    return (
        <>
            <span className="text-special-label truncate text-[0.8125rem] font-semibold">{name}</span>
            <span className="bg-special-label/15 text-special-label shrink-0 rounded-full px-2 text-xs font-medium tabular-nums">
                {levelCount}
            </span>
        </>
    );
}

/**
 * A group heading that can be picked, opening the fees every grade level
 * in it pays. Looks like the heading it replaces, with one more line.
 */
function GroupSummary({
    name,
    levelCount,
    paysFor,
    dirty,
    selected,
    onSelect,
}: {
    name: string;
    levelCount: number;
    paysFor: number;
    dirty: boolean;
    selected: boolean;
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
                selected ? 'bg-primary/20' : 'hover:bg-muted-hover',
            ].join(' ')}
        >
            <span className="flex items-center justify-between gap-2">
                <GroupName name={name} levelCount={levelCount} />
            </span>
            <span className="text-muted-foreground block truncate text-xs">
                {paysFor === 0 ? 'Fees for every grade' : `Every grade pays for ${paysFor}`}
            </span>

            {dirty && (
                <span className="mt-1 block">
                    <Badge tone="warning">Not saved</Badge>
                </span>
            )}
        </button>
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
