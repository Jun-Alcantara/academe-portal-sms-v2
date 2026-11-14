import { Link } from '@inertiajs/react';
import { StairMeter } from './StairMeter';

export interface WizardStep {
    label: string;
    /** What the step asks for, in a line. Shown by WizardStepList. */
    description?: string;
    /** The step's picture, as a public path. Shown by WizardStepList. */
    illustration?: string;
    number: number;
    /** Finished, so it can be gone back to. */
    done: boolean;
    current: boolean;
    /** Null for a step that is not reachable yet, which renders as plain text. */
    url: string | null;
}

/**
 * Where someone is in a multi-step job, and how much of it is left.
 *
 * The same stair meter as the dashboard's "Getting started" card, so setting
 * up and opening read as one climb. Each step is a tag: ticked when done,
 * filled in for the one being worked on, faded for the ones still ahead.
 *
 * A finished step links back to it; one not reached yet does not, because
 * offering a link the server will refuse is worse than offering none.
 */
export function WizardProgress({ steps }: { steps: WizardStep[] }) {
    const done = steps.filter((step) => step.done).length;
    const current = steps.find((step) => step.current)?.number ?? 1;

    return (
        <nav aria-label="Progress">
            <div className="flex items-end gap-3">
                <StairMeter done={done} total={steps.length} />
                <p className="text-foreground text-sm font-semibold tabular-nums">
                    {done} of {steps.length} done
                </p>
                <p className="text-muted-foreground ms-auto text-xs tabular-nums">
                    Step {current} of {steps.length}
                </p>
            </div>

            <ol className="mt-3 flex flex-wrap gap-1.5">
                {steps.map((step) => (
                    <li key={step.number}>
                        <StepTag step={step} />
                    </li>
                ))}
            </ol>
        </nav>
    );
}

/*
 * Done and current both say so in words for screen readers; the tick and the
 * fill are only how it looks.
 */
const looks = {
    current: 'bg-primary text-primary-foreground font-semibold',
    done: 'bg-primary-50 text-primary-700 ring-1 ring-inset ring-primary-200 hover:bg-primary-100 dark:bg-primary-950/60 dark:text-primary-300 dark:ring-primary-800',
    later: 'text-muted-foreground-1 ring-1 ring-inset ring-border',
};

function StepTag({ step }: { step: WizardStep }) {
    const state = step.current ? 'current' : step.done ? 'done' : 'later';
    const className = `inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs transition-colors ${looks[state]}`;

    const content = (
        <>
            {step.done && !step.current ? (
                <TickIcon />
            ) : (
                <span className="tabular-nums">{step.number}.</span>
            )}
            {step.label}
            {step.done && !step.current && <span className="sr-only">(done)</span>}
        </>
    );

    if (step.current) {
        return (
            <span className={className} aria-current="step">
                {content}
            </span>
        );
    }

    if (step.url === null) {
        return <span className={className}>{content}</span>;
    }

    return (
        <Link
            href={step.url}
            className={`${className} focus-visible:outline-primary focus-visible:outline-2 focus-visible:outline-offset-2`}
        >
            {content}
        </Link>
    );
}

function TickIcon() {
    return (
        <svg
            className="size-3"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="3"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <path d="M5 12.5l4.3 4.3L19 7.2" />
        </svg>
    );
}
