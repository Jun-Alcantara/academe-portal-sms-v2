import type { ChecklistStatus } from './checklistRowLooks';

/*
 * The same three meanings as StepBar: green and a tick once done, warm
 * yellow for the step to do now, an outlined number for the rest.
 */
const looks: Record<ChecklistStatus, string> = {
    done: 'bg-emerald-500 text-white dark:bg-emerald-400 dark:text-emerald-950',
    'just-done': 'bg-emerald-500 text-white dark:bg-emerald-400 dark:text-emerald-950',
    next: 'bg-amber-400 text-amber-950 dark:bg-amber-300',
    todo: 'text-primary-700 ring-[1.5px] ring-primary-300 ring-inset dark:text-primary-300 dark:ring-primary-700',
};

interface StepNumberProps {
    number: number;
    status: ChecklistStatus;
    /** For 'just-done': seconds before the tick pops in. */
    popAt?: number;
}

/**
 * A step's place in a list: its number in a circle, which turns into a tick
 * once the step is done. The tick is what says "done"; the colour only
 * repeats it.
 */
export function StepNumber({ number, status, popAt }: StepNumberProps) {
    const done = status === 'done' || status === 'just-done';
    const pops = status === 'just-done' && popAt !== undefined;

    return (
        <span
            className={`grid size-7 shrink-0 place-items-center rounded-full text-[0.8125rem] font-bold ${looks[status]}`}
        >
            {done ? (
                <svg
                    className={`size-3.5 ${pops ? 'motion-safe:animate-tick-pop' : ''}`}
                    style={pops ? { animationDelay: `${popAt}s` } : undefined}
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
            ) : (
                <span aria-hidden="true">{number}</span>
            )}
        </span>
    );
}
