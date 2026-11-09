import { bandTone } from './bandTones';

export interface LadderGroup {
    name: string;
    /** Lowest first. */
    levels: string[];
}

interface GradeLadderProps {
    groups: LadderGroup[];
    /** Small leaves out the words under each group, for a picture inside a card. */
    size?: 'md' | 'sm';
}

const heights = { md: { low: 14, high: 72 }, sm: { low: 8, high: 36 } };

/**
 * Grade levels drawn as a staircase going up: one step per grade, lowest on
 * the left, each group in its own shade, a graduation cap on the last step.
 *
 * The order of grade levels is how the system knows a student's next grade,
 * and the last one is where they graduate. A paragraph can say that; a
 * staircase shows it.
 */
export function GradeLadder({ groups, size = 'md' }: GradeLadderProps) {
    const named = groups.map((group) => ({
        name: group.name.trim() === '' ? 'New group' : group.name.trim(),
        levels: group.levels.map((level) => level.trim()).filter((level) => level !== ''),
    }));
    const total = named.reduce((sum, group) => sum + group.levels.length, 0);

    if (total === 0) {
        return <p className="text-muted-foreground text-xs">No grade levels yet.</p>;
    }

    const { low, high } = heights[size];
    // Where each group's first step sits on the whole staircase.
    const starts = named.map((_, index) =>
        named.slice(0, index).reduce((sum, group) => sum + group.levels.length, 0),
    );

    return (
        <figure aria-label={describe(named)} className="flex items-end gap-1.5">
            {named.map((group, groupIndex) => {
                if (group.levels.length === 0) {
                    return null;
                }

                const tone = bandTone(groupIndex);
                const first = starts[groupIndex];

                return (
                    <div key={groupIndex} className="flex min-w-0 grow flex-col" style={{ flexGrow: group.levels.length }}>
                        <div className="flex items-end gap-0.5" aria-hidden="true">
                            {group.levels.map((level, index) => (
                                <span
                                    key={index}
                                    title={level}
                                    className={`grow rounded-t-[3px] transition-[height] duration-300 ${tone.fill}`}
                                    style={{ height: heightOf(first + index, total, low, high) }}
                                />
                            ))}
                        </div>
                        {size === 'md' && (
                            <div className="mt-1.5 min-w-0 text-xs">
                                <span className="text-foreground block truncate font-semibold">{group.name}</span>
                                <span className="text-muted-foreground block truncate">{range(group.levels)}</span>
                            </div>
                        )}
                    </div>
                );
            })}
            <CapIcon size={size} />
        </figure>
    );
}

function heightOf(step: number, total: number, low: number, high: number): number {
    return total <= 1 ? high : low + (step * (high - low)) / (total - 1);
}

function range(levels: string[]): string {
    return levels.length === 1 ? levels[0] : `${levels[0]} → ${levels[levels.length - 1]}`;
}

/** Read out in words, since the staircase itself is hidden from screen readers. */
function describe(groups: LadderGroup[]): string {
    const last = groups.flatMap((group) => group.levels).at(-1);

    return `Grade levels from lowest to highest: ${groups
        .filter((group) => group.levels.length > 0)
        .map((group) => `${group.name}, ${range(group.levels)}`)
        .join('; ')}. Students graduate after ${last}.`;
}

function CapIcon({ size }: { size: 'md' | 'sm' }) {
    return (
        <span
            className={`text-primary-700 shrink-0 self-start dark:text-primary-300 ${size === 'md' ? '' : 'hidden'}`}
            title="Students graduate here"
            aria-hidden="true"
        >
            <svg className="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.75" strokeLinecap="round" strokeLinejoin="round">
                <path d="M2 9l10-5 10 5-10 5-10-5z" />
                <path d="M6 11v5c3 2 9 2 12 0v-5" />
                <path d="M22 9v5" />
            </svg>
        </span>
    );
}
