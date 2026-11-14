import { Link } from '@inertiajs/react';
import { SpotIllustration } from './SpotIllustration';
import { StairMeter } from './StairMeter';
import type { WizardStep } from './WizardProgress';

/**
 * Every step of a multi-step job down one side of the screen, each with its
 * picture and what it asks for, so the whole job can be read at a glance.
 * The step being worked on is ringed; finished ones carry a tick and link
 * back; ones not reached yet are faded and are plain text.
 *
 * Built for a wide screen, beside the form. On a narrow one, WizardProgress
 * says the same in a strip across the top.
 */
export function WizardStepList({
    steps,
    title,
}: {
    steps: WizardStep[];
    /** The whole job's name, above the steps. */ title?: string;
}) {
    const done = steps.filter((step) => step.done).length;

    return (
        <nav aria-label="Progress" className="bg-card ring-card-line rounded-2xl p-3 shadow-xs ring-1">
            {title && <h2 className="text-foreground px-2 pt-1 pb-2 text-base font-semibold">{title}</h2>}
            <ol>
                {steps.map((step, index) => (
                    <li key={step.number} className="relative">
                        {/* The thread from one step's picture down to the next. */}
                        {index < steps.length - 1 && (
                            <span aria-hidden="true" className="bg-border absolute start-8 top-16 -bottom-2 w-px" />
                        )}
                        <StepRow step={step} />
                    </li>
                ))}
            </ol>

            <div className="border-border mt-3 flex items-end gap-3 border-t px-2 pt-3">
                <StairMeter done={done} total={steps.length} size="sm" />
                <p className="text-foreground text-xs font-semibold tabular-nums">
                    {done} of {steps.length} done
                </p>
            </div>
        </nav>
    );
}

const looks = {
    current: { row: 'bg-primary/10', picture: 'ring-2 ring-primary bg-card' },
    done: { row: 'hover:bg-muted-hover', picture: 'ring-1 ring-primary-200 bg-card dark:ring-primary-800' },
    later: { row: 'opacity-60', picture: 'ring-1 ring-border bg-card' },
};

function StepRow({ step }: { step: WizardStep }) {
    const state = step.current ? 'current' : step.done ? 'done' : 'later';
    const className = `relative my-1 flex items-start gap-3 rounded-xl p-2 transition-colors ${looks[state].row}`;

    const content = (
        <>
            <span className={`relative grid size-12 shrink-0 place-items-center rounded-full ${looks[state].picture}`}>
                {step.illustration && <SpotIllustration src={step.illustration} size="xs" />}
                {step.done && !step.current && <TickBadge />}
            </span>
            <span className="min-w-0 pt-0.5">
                <span className="text-foreground block text-sm font-semibold">
                    <span className="text-muted-foreground-1 me-1 tabular-nums">{step.number}.</span>
                    {step.label}
                    {step.done && !step.current && <span className="sr-only"> (done)</span>}
                </span>
                {step.description && (
                    <span className="text-muted-foreground mt-0.5 block text-xs">{step.description}</span>
                )}
            </span>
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

function TickBadge() {
    return (
        <span className="bg-primary text-primary-foreground absolute -end-1 -bottom-1 grid size-5 place-items-center rounded-full">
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
        </span>
    );
}
