import type { NextStep } from './types';

/*
 * Waiting on staff is the line to act on, so it carries the primary colour.
 * Waiting on the family is only to know, so it stays quiet.
 */
const looks: Record<NextStep['waitingOn'], { box: string; dot: string; label: string }> = {
    staff: { box: 'bg-primary/10 text-foreground', dot: 'bg-primary', label: 'Your move' },
    family: { box: 'bg-muted text-muted-foreground', dot: 'bg-muted-foreground', label: 'With the family' },
};

/** Whose move it is on an undecided application, said in one line. */
export function NextStepLine({ step }: { step: NextStep }) {
    const look = looks[step.waitingOn];

    return (
        <div className={`mb-4 flex gap-2.5 rounded-lg px-3 py-2.5 text-sm ${look.box}`}>
            <span className={`mt-1.5 size-2 shrink-0 rounded-full ${look.dot}`} aria-hidden="true" />
            <p>
                <span className="font-medium">{look.label}.</span> {step.text}
            </p>
        </div>
    );
}
