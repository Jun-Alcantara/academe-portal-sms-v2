import type { HTMLAttributes } from 'react';

export type StepBarState = 'done' | 'now' | 'later';

/*
 * One meaning per colour, the same ones the numbered list uses: green for
 * done, warm yellow for the step to do now, and the scheme's own pale blue
 * for what is still to come.
 */
const fills: Record<StepBarState, string> = {
    done: 'bg-emerald-500 dark:bg-emerald-400',
    now: 'bg-amber-400 dark:bg-amber-300',
    later: 'bg-primary-100 dark:bg-primary-900',
};

interface StepBarProps {
    /** One entry per step, in order. */
    steps: StepBarState[];
    /**
     * The id of the heading that names what is being measured. Given one, the
     * bar is announced as a progress bar; without one it is decoration.
     */
    labelledBy?: string;
}

/**
 * Progress as a row of pieces, one per step, each coloured by where that
 * step stands. Wider than a count, so it reads from across the room, and the
 * yellow piece shows which step is up without reading a word.
 */
export function StepBar({ steps, labelledBy }: StepBarProps) {
    const done = steps.filter((state) => state === 'done').length;

    const meaning: HTMLAttributes<HTMLDivElement> = labelledBy
        ? {
              role: 'progressbar',
              'aria-labelledby': labelledBy,
              'aria-valuemin': 0,
              'aria-valuemax': steps.length,
              'aria-valuenow': done,
              'aria-valuetext': `${done} of ${steps.length} done`,
          }
        : { 'aria-hidden': true };

    return (
        <div className="flex gap-1" {...meaning}>
            {steps.map((state, index) => (
                <span
                    key={index}
                    className={`h-2 grow rounded-full transition-colors duration-500 ${fills[state]}`}
                />
            ))}
        </div>
    );
}
