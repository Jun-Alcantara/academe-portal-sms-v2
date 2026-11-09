import {
    ButtonLink,
    CHECKLIST_TICK_AT,
    ChecklistRow,
    StepNumber,
    StepParts,
    type ChecklistStatus,
} from '@/components/ui';
import { ArrowIcon } from './stepIcons';
import { CONTINUE, nextStep, STEP_WORDS, stepAction } from './steps';
import type { GettingStartedStep, StepKey } from './types';

/*
 * The way into each step. The next step has none here: its one filled button
 * is in the Up next panel beside the list. The rest are quiet links, and a
 * done step is just "Open", for going back to change something.
 */
const actions: Record<Exclude<ChecklistStatus, 'next'>, { variant: 'ghost-primary' | 'ghost'; arrow: boolean }> = {
    todo: { variant: 'ghost-primary', arrow: true },
    done: { variant: 'ghost', arrow: false },
    'just-done': { variant: 'ghost', arrow: false },
};

/** Rows below one that has just finished slide up after it, one after another. */
const SHIFT_AT = 0.55;
const SHIFT_GAP = 0.06;

interface GettingStartedListProps {
    steps: GettingStartedStep[];
    /** Steps finished since this person last looked. They get a "Just now" and a flourish. */
    justDone: StepKey[];
}

/**
 * What is left to set up, one numbered row per step, in the order it is best
 * done. The numbers make the order easy to follow; any step can still be
 * done first, and each ticks itself whenever it is set up.
 */
export function GettingStartedList({ steps, justDone }: GettingStartedListProps) {
    const next = nextStep(steps);
    const firstFresh = steps.findIndex((step) => justDone.includes(step.key));

    return (
        <div>
            <ol className="flex flex-col gap-1">
                {steps.map((step, index) => (
                    <StepRow
                        key={step.key}
                        step={step}
                        number={index + 1}
                        status={statusOf(step, step.key === next?.key, justDone)}
                        shiftAt={shiftOf(index, firstFresh)}
                    />
                ))}
            </ol>
            <p className="text-muted-foreground-1 mt-3 px-3 text-xs">
                Each step ticks itself as soon as it is set up, so there is nothing to tick by hand.
            </p>
        </div>
    );
}

/** When a row slides up: only the rows below the first one just finished move, one after another. */
function shiftOf(index: number, firstFresh: number): number | undefined {
    if (firstFresh < 0 || index <= firstFresh) {
        return undefined;
    }

    return SHIFT_AT + (index - firstFresh - 1) * SHIFT_GAP;
}

interface StepRowProps {
    step: GettingStartedStep;
    number: number;
    status: ChecklistStatus;
    /** When it slides up, if a row above it has just finished. */
    shiftAt?: number;
}

function StepRow({ step, number, status, shiftAt }: StepRowProps) {
    return (
        <li
            className={shiftAt === undefined ? undefined : 'motion-safe:animate-row-shift'}
            style={shiftAt === undefined ? undefined : { animationDelay: `${shiftAt}s` }}
        >
            <ChecklistRow
                marker={<StepNumber number={number} status={status} popAt={CHECKLIST_TICK_AT} />}
                title={step.done ? STEP_WORDS[step.key].done : step.title}
                status={status}
                action={status === 'next' ? undefined : <StepAction step={step} status={status} />}
            >
                {showsParts(step, status) && <StepParts parts={step.parts} />}
            </ChecklistRow>
        </li>
    );
}

/**
 * The next step spells itself out in the Up next panel, so here every row is
 * a title and a way in, which keeps the list short. A later step already
 * started still shows its parts, so it is clear what "Continue" will pick up.
 */
function showsParts(step: GettingStartedStep, status: ChecklistStatus): boolean {
    if (status === 'next' || step.done || step.parts.length === 0) {
        return false;
    }

    return step.parts.some((part) => part.done);
}

function statusOf(step: GettingStartedStep, isNext: boolean, justDone: StepKey[]): ChecklistStatus {
    if (step.done) {
        return justDone.includes(step.key) ? 'just-done' : 'done';
    }

    return isNext ? 'next' : 'todo';
}

/**
 * A link styled as a button. "Open" and "Continue" say nothing on their own
 * when a screen reader lists every link on the page, so those two carry the
 * step's title for screen readers too: "Open: Invite your staff".
 *
 * That name is given whole, to screen readers only, with the visible word
 * hidden from them. Tacking ": Invite your staff" on after the word does not
 * work: browsers put a space before text hidden that way, and it is read
 * out as "Open : Invite your staff".
 */
function StepAction({ step, status }: { step: GettingStartedStep; status: Exclude<ChecklistStatus, 'next'> }) {
    const look = actions[status];
    const { label, url } = step.done ? { label: 'Open', url: step.url } : stepAction(step);
    const vague = label === 'Open' || label === CONTINUE;

    return (
        <ButtonLink href={url} variant={look.variant} size="sm">
            {vague ? (
                <>
                    <span aria-hidden="true">{label}</span>
                    <span className="sr-only">{`${label}: ${step.title}`}</span>
                </>
            ) : (
                label
            )}
            {look.arrow && <ArrowIcon />}
        </ButtonLink>
    );
}
