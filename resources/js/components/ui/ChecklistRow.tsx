import type { ReactNode } from 'react';
import { looks, tags, type ChecklistStatus } from './checklistRowLooks';
import { IconTile } from './IconTile';

export type { ChecklistStatus } from './checklistRowLooks';

/** When the 'just-done' flourish starts, so it lands after whatever else on the page moved first. */
const FLOURISH = 1.05;

const after = (seconds: number) => ({ animationDelay: `${FLOURISH + seconds}s` });

interface ChecklistRowProps {
    icon: ReactNode;
    title: ReactNode;
    description?: ReactNode;
    status: ChecklistStatus;
    /** A link or button on the right, such as "Set up fees" or "Open". */
    action?: ReactNode;
    /** Anything under the words, such as the step's parts. It runs on under the action, where there is room. */
    children?: ReactNode;
}

/**
 * One line of a setup checklist: an icon, what the step is, and the way in.
 *
 * The step to do now gets a tinted box and a "Next step" tag, and is the
 * only one whose action should be a filled button. Done steps shrink to a
 * line with a tick, so what is left stands out.
 */
export function ChecklistRow({ icon, title, description, status, action, children }: ChecklistRowProps) {
    const look = looks[status];
    const fresh = status === 'just-done';

    return (
        <div className={`@container rounded-xl ${look.box}`} style={fresh ? after(0) : undefined}>
            <div className={`grid items-center gap-x-3 gap-y-2 px-3 ${look.layout.grid} ${look.pad}`}>
                <IconTile
                    icon={icon}
                    tone={look.tile}
                    tick={look.tile === 'done' && (fresh ? { popAt: FLOURISH + 0.1 } : true)}
                />
                <div className="min-w-0">
                    <RowTitle title={title} status={status} />
                    {description && (
                        <p className="text-muted-foreground-1 mt-0.5 text-[0.8125rem] leading-[1.125rem]">
                            {description}
                        </p>
                    )}
                </div>
                {children && <div className="col-start-2 min-w-0 @md:col-end-4">{children}</div>}
                <div className={`relative flex items-center gap-2 ${look.layout.end}`}>
                    {fresh && <FloatChip />}
                    {look.tile === 'done' && <DoneLabel fresh={fresh} />}
                    {action}
                </div>
            </div>
        </div>
    );
}

function RowTitle({ title, status }: { title: ReactNode; status: ChecklistStatus }) {
    const tag = tags[status];

    return (
        <p className="text-foreground flex flex-wrap items-center gap-x-2 gap-y-1 text-sm leading-5 font-bold">
            {title}
            {tag && (
                <span
                    className={`rounded-full px-2 py-px text-[11px] leading-4 font-bold ${tag.className}`}
                    style={status === 'just-done' ? after(0.15) : undefined}
                >
                    {tag.label}
                </span>
            )}
        </p>
    );
}

/* "Done" in words beside the tick. On a narrow row the tick and the
   past-tense title already say it, so the word gives way to the title. */
function DoneLabel({ fresh }: { fresh: boolean }) {
    return (
        <span
            className={`text-primary-700 hidden items-center gap-1 text-[0.8125rem] font-bold @md:inline-flex dark:text-primary-300 ${fresh ? 'motion-safe:animate-fade-up' : ''}`}
            style={fresh ? after(0.15) : undefined}
        >
            <svg
                className="size-[15px]"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth="2.6"
                strokeLinecap="round"
                strokeLinejoin="round"
                aria-hidden="true"
            >
                <path d="M5 12.5l4.3 4.3L19 7.2" />
            </svg>
            Done
        </span>
    );
}

function FloatChip() {
    return (
        <span
            aria-hidden="true"
            className="bg-primary-700 text-primary-foreground pointer-events-none absolute -top-5 left-0 rounded-full px-2 text-[11px] leading-4 font-bold whitespace-nowrap opacity-0 motion-safe:animate-float-up dark:bg-primary-300 dark:text-primary-950"
            style={after(0.25)}
        >
            +1 step
        </span>
    );
}
