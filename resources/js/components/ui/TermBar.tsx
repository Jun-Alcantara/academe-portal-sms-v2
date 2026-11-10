import { bandTone } from './bandTones';
import { asReadable } from './dates';

/**
 * One term on a drawn year: a block from its first school day to its last,
 * with its name and how many school days it has.
 */
export function TermBar({
    name,
    first,
    last,
    dayCount,
    toneIndex,
    startsOn,
    endsOn,
}: {
    name: string;
    /** Index of its first and last school day on the drawing. */
    first: number;
    last: number;
    dayCount: number;
    toneIndex: number;
    startsOn: string;
    endsOn: string;
}) {
    const tone = bandTone(toneIndex);
    const days = last - first + 1;

    return (
        <div
            title={`${name}: ${asReadable(startsOn)} to ${asReadable(endsOn)}, ${days} school days`}
            className={`absolute inset-y-0.5 flex items-center justify-center gap-1 overflow-hidden rounded-sm px-2 text-xs font-semibold ${tone.fill} ${tone.text}`}
            style={{
                left: `${(first / dayCount) * 100}%`,
                width: `${(days / dayCount) * 100}%`,
            }}
        >
            <span className="truncate">{name}</span>
            <span className="shrink-0 font-normal opacity-90">· {days} days</span>
        </div>
    );
}
