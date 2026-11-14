import { Link } from '@inertiajs/react';
import { Button, Celebration, IconTile } from '@/components/ui';
import { StepIcon } from './stepIcons';
import { inWords, STEP_WORDS } from './steps';
import type { GettingStartedStep } from './types';

/** The opening-day picture. */
export const OPENING_DAY_PICTURE = '/images/getting-started/opening-day.svg';

interface GettingStartedDoneProps {
    steps: GettingStartedStep[];
    onHide: () => void;
}

/**
 * What "Getting started" becomes once every step is done: the opening-day
 * banner in place of the card, a badge for each step that leads back to its
 * screen, and the way to put it away for good.
 */
export function GettingStartedDone({ steps, onHide }: GettingStartedDoneProps) {
    return (
        <Celebration
            eyebrow="Opening day"
            title="Your school is ready to open!"
            illustration={OPENING_DAY_PICTURE}
            actions={<Button onClick={onHide}>Hide getting started</Button>}
        >
            <p>
                All {inWords(steps.length)} steps are done. Parents can apply now, and your staff can get to
                work.
            </p>
            <ul className="mt-4 grid gap-2 text-start sm:grid-cols-2" aria-label="What you set up">
                {steps.map((step) => (
                    <li key={step.key}>
                        <DoneBadge step={step} />
                    </li>
                ))}
            </ul>
            <p className="mt-4 text-xs">
                You can still change any of these from the menu. If something comes undone later, a reminder
                shows up here.
            </p>
        </Celebration>
    );
}

/** A finished step, leading back to its screen. */
function DoneBadge({ step }: { step: GettingStartedStep }) {
    return (
        <Link
            href={step.url}
            className="ring-card-line hover:bg-muted-hover focus-visible:outline-primary flex items-center gap-2.5 rounded-xl py-2 pr-2.5 pl-2 ring-1 transition-colors ring-inset focus-visible:outline-2 focus-visible:outline-offset-2"
        >
            <IconTile icon={<StepIcon step={step.key} />} tone="done" size="sm" tick />
            <span className="min-w-0">
                <span className="text-foreground block text-[0.8125rem] leading-[1.125rem] font-bold">
                    {STEP_WORDS[step.key].badge}
                </span>
                <span className="block text-xs leading-4 font-bold text-emerald-700 dark:text-emerald-300">
                    Done
                </span>
            </span>
        </Link>
    );
}
