import { Link } from '@inertiajs/react';

export interface StepPart {
    label: string;
    done: boolean;
    /** The screen where this part is done. */
    url: string;
}

/*
 * Done parts are ticked and written in full strength; parts still to do get
 * an empty circle. Screen readers cannot see a tick, so each chip's name
 * says it in words: "Fee items, done". That name is given whole, to screen
 * readers only, with the visible label hidden from them. Tacking ", done"
 * on after the label does not work: browsers put a space before text hidden
 * that way, and it is read out as "Fee items , done".
 */
const looks = {
    done: {
        chip: 'text-foreground font-semibold',
        dot: 'bg-primary text-primary-foreground',
        note: ', done',
    },
    todo: {
        chip: 'text-muted-foreground-2',
        dot: 'ring-[1.5px] ring-muted-foreground ring-inset',
        note: ', not yet',
    },
};

/**
 * The parts a bigger step is made of, as a row of small chips, each a link
 * to the screen where that part is done.
 *
 * "Set up your fees" is three jobs on three screens. Showing which of them
 * are finished, and taking people straight to the one that is not, saves
 * them hunting for what is left. Once some are done it also says how many,
 * because "1 of 3 parts done" is quicker to read than three chips.
 */
export function StepParts({ parts }: { parts: StepPart[] }) {
    const done = parts.filter((part) => part.done).length;

    return (
        <div>
            {done > 0 && done < parts.length && (
                <p className="text-primary-700 mb-1.5 text-xs font-bold dark:text-primary-300">
                    {done} of {parts.length} parts done
                </p>
            )}
            <ul className="flex flex-wrap gap-1.5" aria-label="Parts of this step">
                {/* Each item a flex box, so its chip sits flush in it, not on a line of text. */}
                {parts.map((part) => (
                    <li key={part.label} className="flex">
                        <PartChip part={part} />
                    </li>
                ))}
            </ul>
        </div>
    );
}

function PartChip({ part }: { part: StepPart }) {
    const look = looks[part.done ? 'done' : 'todo'];

    return (
        <Link
            href={part.url}
            className={`bg-muted-hover hover:bg-primary-100 focus-visible:outline-primary inline-flex items-center gap-1.5 rounded-full py-[3px] pr-2.5 pl-1 text-xs leading-4 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 dark:hover:bg-primary-900 ${look.chip}`}
        >
            <span className={`grid size-[15px] shrink-0 place-items-center rounded-full ${look.dot}`}>
                {part.done && (
                    <svg
                        className="size-[9px]"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="3.2"
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        aria-hidden="true"
                    >
                        <path d="M5 12.5l4.3 4.3L19 7.2" />
                    </svg>
                )}
            </span>
            <span aria-hidden="true">{part.label}</span>
            <span className="sr-only">{`${part.label}${look.note}`}</span>
        </Link>
    );
}
