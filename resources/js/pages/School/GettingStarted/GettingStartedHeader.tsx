import type { Ref } from 'react';
import { Button, CountRoll, StairMeter } from '@/components/ui';
import { HideIcon } from './stepIcons';
import { inWordsCapitalised } from './steps';

interface GettingStartedHeaderProps {
    /** Names the card's section, and labels the stair meter. */
    headingId: string;
    headingRef?: Ref<HTMLHeadingElement>;
    done: number;
    total: number;
    /** The count to move from. */
    from: number;
    /** Leave out to drop the Hide button: the celebration has its own. */
    onHide?: () => void;
}

/**
 * The top of the "Getting started" card: what it is, how many things it
 * holds, and the count so far, with a way to put the card away.
 *
 * The heading can take focus, so a keyboard user brought back to the card
 * lands at its start.
 */
export function GettingStartedHeader({ headingId, headingRef, done, total, from, onHide }: GettingStartedHeaderProps) {
    return (
        <header className="flex flex-wrap items-start justify-between gap-x-4 gap-y-3 px-5 pt-5 pb-4">
            <div className="min-w-0">
                <h2
                    id={headingId}
                    ref={headingRef}
                    tabIndex={-1}
                    className="text-foreground text-[0.9375rem] leading-6 font-bold focus:outline-none"
                >
                    Getting started
                </h2>
                <p className="text-muted-foreground-1 mt-0.5 text-sm">
                    {inWordsCapitalised(total)} things to set up before your school opens its doors.
                </p>
            </div>
            <div className="flex shrink-0 items-center gap-3.5">
                <Count done={done} total={total} from={from} headingId={headingId} />
                {onHide && (
                    <Button variant="ghost" size="sm" onClick={onHide}>
                        <HideIcon />
                        Hide
                    </Button>
                )}
            </div>
        </header>
    );
}

/**
 * The count: a stair meter, read out as a progress bar, and the same count
 * in words, which screen readers skip so it is not heard twice.
 */
function Count({ done, total, from, headingId }: { done: number; total: number; from: number; headingId: string }) {
    return (
        <span className="flex items-end gap-2.5">
            <StairMeter done={done} total={total} previous={from} labelledBy={headingId} />
            <span
                aria-hidden="true"
                className="text-foreground text-[0.8125rem] leading-[1.125rem] font-bold whitespace-nowrap"
            >
                <CountRoll value={done} previous={from} /> of {total} done
            </span>
        </span>
    );
}
