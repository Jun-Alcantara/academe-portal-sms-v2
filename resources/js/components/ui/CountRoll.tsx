/**
 * A number that rolls up from its old value to its new one, like an
 * odometer: the old number slides up out of view as the new one arrives.
 *
 * A count that changes without moving is easy to miss, and one that flashes
 * is alarming. Rolling says "this went up" in the quietest way there is.
 * With nothing to roll from, or with reduced motion, it is just the number.
 * Screen readers only ever hear the new value.
 */
export function CountRoll({ value, previous = value }: { value: number; previous?: number }) {
    if (previous === value) {
        return <span className="tabular-nums">{value}</span>;
    }

    return (
        <span className="inline-flex h-[1lh] items-start overflow-hidden align-bottom tabular-nums">
            <span className="sr-only">{value}</span>
            <span
                aria-hidden="true"
                className="flex flex-col [transform:translateY(-50%)] motion-safe:animate-count-roll"
                style={{ animationDelay: '1.05s' }}
            >
                <span>{previous}</span>
                <span>{value}</span>
            </span>
        </span>
    );
}
