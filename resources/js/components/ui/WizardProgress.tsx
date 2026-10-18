import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';

export interface WizardStep {
    label: string;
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
 * A step that has been finished is a link back to it; one that has not been
 * reached is not, because offering a link the server will refuse is worse
 * than offering none.
 */
export function WizardProgress({ steps }: { steps: WizardStep[] }) {
    const done = steps.filter((step) => step.done).length;

    return (
        <nav aria-label="Progress">
            <p className="text-muted-foreground text-xs font-medium">
                Step {steps.find((step) => step.current)?.number ?? 1} of {steps.length}
            </p>

            <div
                className="bg-muted mt-2 h-1.5 overflow-hidden rounded-full"
                role="progressbar"
                aria-valuenow={done}
                aria-valuemin={0}
                aria-valuemax={steps.length}
            >
                <div
                    className="bg-primary h-full rounded-full transition-[width] duration-300"
                    style={{ width: `${(done / steps.length) * 100}%` }}
                />
            </div>

            <ol className="mt-3 flex flex-wrap gap-x-4 gap-y-1">
                {steps.map((step) => (
                    <li key={step.number}>
                        <StepLabel step={step} />
                    </li>
                ))}
            </ol>
        </nav>
    );
}

function StepLabel({ step }: { step: WizardStep }): ReactNode {
    const text = (
        <>
            <span className="tabular-nums">{step.number}.</span> {step.label}
        </>
    );

    if (step.current) {
        return (
            <span
                className="text-foreground text-xs font-semibold"
                aria-current="step"
            >
                {text}
            </span>
        );
    }

    if (step.url === null) {
        return <span className="text-muted-foreground/60 text-xs">{text}</span>;
    }

    return (
        <Link
            href={step.url}
            className="text-muted-foreground hover:text-foreground text-xs"
        >
            {text}
        </Link>
    );
}
