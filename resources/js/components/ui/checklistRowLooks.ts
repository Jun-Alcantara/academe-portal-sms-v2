/*
 * The look of each ChecklistRow status, kept beside the row so the row
 * itself reads as layout only.
 */
export type ChecklistStatus = 'next' | 'todo' | 'done' | 'just-done';

/*
 * Steps still to do put their action beside the words when the row is wide
 * enough and under them when it is not, judged by the row's own width. A
 * done step's "Open" is short enough to stay beside its one-line title at
 * any width, which keeps finished rows to a single line on a phone too.
 */
const stacking = {
    grid: 'grid-cols-[1.75rem_minmax(0,1fr)] @md:grid-cols-[1.75rem_minmax(0,1fr)_auto]',
    end: 'col-start-2 @md:col-start-3 @md:row-start-1 @md:justify-self-end',
};
const inline = {
    grid: 'grid-cols-[1.75rem_minmax(0,1fr)_auto]',
    end: 'col-start-3 row-start-1 justify-self-end',
};

/*
 * How each status looks. 'just-done' is 'done' plus a one-off flourish: the
 * row dips and lifts with a wash of colour, its tick pops in, and "+1 step"
 * floats away. All of it settles into exactly the 'done' look. The wash is
 * a custom property because keyframes cannot hold a dark-mode variant.
 */
export const looks: Record<
    ChecklistStatus,
    { box: string; pad: string; layout: typeof stacking }
> = {
    next: {
        box: 'bg-primary-50 ring-1 ring-primary-200 ring-inset dark:bg-primary-950/60 dark:ring-primary-800',
        pad: 'py-3',
        layout: stacking,
    },
    todo: { box: '', pad: 'py-3', layout: stacking },
    done: { box: '', pad: 'py-2', layout: inline },
    'just-done': {
        box: '[--flash:var(--color-emerald-100)] motion-safe:animate-row-lift dark:[--flash:var(--color-emerald-900)]',
        pad: 'py-2',
        layout: inline,
    },
};

/*
 * A word beside the title for the two statuses worth pointing at, in the
 * same colours as StepNumber and StepBar: warm yellow for now, green for
 * done.
 */
export const tags: Partial<Record<ChecklistStatus, { label: string; className: string }>> = {
    next: {
        label: 'Up next',
        className: 'bg-amber-300 text-amber-950 dark:bg-amber-300/90',
    },
    'just-done': {
        label: 'Just now',
        className:
            'bg-emerald-100 text-emerald-800 motion-safe:animate-fade-up dark:bg-emerald-900 dark:text-emerald-200',
    },
};
