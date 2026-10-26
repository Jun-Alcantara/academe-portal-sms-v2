import { Link } from '@inertiajs/react';
import type { CSSProperties } from 'react';
import { Button, IconTile } from '@/components/ui';
import { StepIcon } from './stepIcons';
import { inWords, STEP_WORDS } from './steps';
import type { GettingStartedStep } from './types';

interface GettingStartedDoneProps {
    steps: GettingStartedStep[];
    /** It all just came true on this visit: let the panel arrive in turn. */
    animate: boolean;
    onHide: () => void;
}

/**
 * What the list turns into once every step is done: a short celebration, a
 * badge for each step that leads back to its screen, and the way to put the
 * card away for good.
 */
export function GettingStartedDone({ steps, animate, onHide }: GettingStartedDoneProps) {
    // Each part fades up in turn, but only on the visit it all came true.
    const enter = animate ? 'motion-safe:animate-fade-up' : '';
    const at = (seconds: number): CSSProperties | undefined =>
        animate ? { animationDelay: `${seconds}s` } : undefined;

    return (
        <div className="pt-1">
            <p
                className={`text-primary-700 text-[11px] font-bold tracking-[0.08em] uppercase dark:text-primary-300 ${enter}`}
                style={at(0.15)}
            >
                Opening day
            </p>
            <h3
                className={`text-foreground mt-1.5 text-2xl leading-[1.875rem] font-bold tracking-[-0.01em] ${enter}`}
                style={at(0.25)}
            >
                Your school is ready to open.
            </h3>
            <p
                className={`text-muted-foreground-1 mt-2 max-w-md text-sm leading-[1.3rem] ${enter}`}
                style={at(0.35)}
            >
                All {inWords(steps.length)} steps are done. The bell is ringing and the flag is up. Parents
                can apply now, and your staff can get to work.
            </p>
            <ul className="mt-4 grid gap-2 @sm:grid-cols-2" aria-label="What you set up">
                {steps.map((step, index) => (
                    <li key={step.key}>
                        <DoneBadge step={step} tick={animate ? { popAt: 1.6 + index * 0.09 } : true} />
                    </li>
                ))}
            </ul>
            <div className={`mt-5 ${enter}`} style={at(1.4)}>
                <div className="flex flex-wrap items-center gap-x-3.5 gap-y-2">
                    <Button onClick={onHide}>Hide getting started</Button>
                    <p className="text-muted-foreground-1 text-[0.8125rem]">
                        You can still change any of these from the menu.
                    </p>
                </div>
                <p className="text-muted-foreground-1 mt-3 text-xs">
                    If something comes undone later, a reminder shows up on your dashboard.
                </p>
            </div>
        </div>
    );
}

/** A finished step, leading back to its screen. Its tick pops in when the panel has just arrived. */
function DoneBadge({ step, tick }: { step: GettingStartedStep; tick: true | { popAt: number } }) {
    return (
        <Link
            href={step.url}
            className="ring-card-line hover:bg-muted-hover focus-visible:outline-primary flex items-center gap-2.5 rounded-xl py-2 pr-2.5 pl-2 ring-1 transition-colors ring-inset focus-visible:outline-2 focus-visible:outline-offset-2"
        >
            <IconTile icon={<StepIcon step={step.key} />} tone="done" size="sm" tick={tick} />
            <span className="min-w-0">
                <span className="text-foreground block text-[0.8125rem] leading-[1.125rem] font-bold">
                    {STEP_WORDS[step.key].badge}
                </span>
                <span className="text-primary-700 block text-xs leading-4 font-bold dark:text-primary-300">
                    Done
                </span>
            </span>
        </Link>
    );
}
