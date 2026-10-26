import { ButtonLink, ChecklistRow, StepParts, type ChecklistStatus } from '@/components/ui';
import { ArrowIcon, StepIcon } from './stepIcons';
import { CONTINUE, nextStep, STEP_WORDS, stepAction } from './steps';
import type { GettingStartedStep, StepKey } from './types';

/*
 * The way into each step. Only the next step gets a filled button, so there
 * is one obvious thing to do; the rest are quiet links, and a done step is
 * just "Open", for going back to change something.
 */
const actions: Record<
    ChecklistStatus,
    { variant: 'primary' | 'ghost-primary' | 'ghost'; size: 'md' | 'sm'; arrow: boolean }
> = {
    next: { variant: 'primary', size: 'md', arrow: true },
    todo: { variant: 'ghost-primary', size: 'sm', arrow: true },
    done: { variant: 'ghost', size: 'sm', arrow: false },
    'just-done': { variant: 'ghost', size: 'sm', arrow: false },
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
 * What is left to set up, one row per step, in the order it is best done.
 *
 * A numbered list, because the order is a recommendation, but without
 * numbers on the rows: the stairs in the picture count steps done in any
 * order, and "step 2" next to fees would suggest otherwise.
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
    status: ChecklistStatus;
    /** When it slides up, if a row above it has just finished. */
    shiftAt?: number;
}

function StepRow({ step, status, shiftAt }: StepRowProps) {
    return (
        <li
            className={shiftAt === undefined ? undefined : 'motion-safe:animate-row-shift'}
            style={shiftAt === undefined ? undefined : { animationDelay: `${shiftAt}s` }}
        >
            <ChecklistRow
                icon={<StepIcon step={step.key} />}
                title={step.done ? STEP_WORDS[step.key].done : step.title}
                description={status === 'next' ? step.description : undefined}
                status={status}
                action={<StepAction step={step} status={status} />}
            >
                {showsParts(step, status) && <StepParts parts={step.parts} />}
            </ChecklistRow>
        </li>
    );
}

/**
 * Only the next step spells itself out in full, with its description and
 * all its parts; the rest are a title and a way in, which keeps the card
 * short. A step already started still shows its parts, so it is clear what
 * "Continue" will pick up.
 */
function showsParts(step: GettingStartedStep, status: ChecklistStatus): boolean {
    if (step.done || step.parts.length === 0) {
        return false;
    }

    return status === 'next' || step.parts.some((part) => part.done);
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
function StepAction({ step, status }: { step: GettingStartedStep; status: ChecklistStatus }) {
    const look = actions[status];
    const { label, url } = step.done ? { label: 'Open', url: step.url } : stepAction(step);
    const vague = label === 'Open' || label === CONTINUE;

    return (
        <ButtonLink href={url} variant={look.variant} size={look.size}>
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
