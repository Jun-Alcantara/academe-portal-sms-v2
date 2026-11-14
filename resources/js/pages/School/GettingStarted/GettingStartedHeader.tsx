import type { Ref } from 'react';
import { Button, CountRoll, StepBar, type StepBarState } from '@/components/ui';
import { HideIcon } from './stepIcons';
import { inWordsCapitalised } from './steps';

interface GettingStartedHeaderProps {
    /** Names the card's section, and labels the step bar. */
    headingId: string;
    headingRef?: Ref<HTMLHeadingElement>;
    done: number;
    total: number;
    /** The count to move from. */
    from: number;
    /** Where each step stands, in order, for the bar under the title. */
    bar: StepBarState[];
    onHide: () => void;
}

/**
 * The top of the "Getting started" card: what it is, how many things it
 * holds, the count so far, and a bar with one piece per step, with a way to
 * put the card away.
 *
 * The heading can take focus, so a keyboard user brought back to the card
 * lands at its start.
 */
export function GettingStartedHeader({
    headingId,
    headingRef,
    done,
    total,
    from,
    bar,
    onHide,
}: GettingStartedHeaderProps) {
    return (
        <header className="px-5 pt-5 pb-5">
            <div className="flex flex-wrap items-start justify-between gap-x-4 gap-y-3">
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
                    <span
                        aria-hidden="true"
                        className="text-foreground text-[0.8125rem] leading-[1.125rem] font-bold whitespace-nowrap"
                    >
                        <CountRoll value={done} previous={from} /> of {total} done
                    </span>
                    <Button variant="ghost" size="sm" onClick={onHide}>
                        <HideIcon />
                        Hide
                    </Button>
                </div>
            </div>
            <div className="mt-4">
                <StepBar steps={bar} labelledBy={headingId} />
            </div>
        </header>
    );
}

