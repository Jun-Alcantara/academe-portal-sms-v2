import type { ReactNode } from 'react';

export interface TimelineEntry {
    key: string | number;
    /** What happened, in a line. */
    title: ReactNode;
    /** The detail under it, if the title does not say it all. */
    body?: ReactNode;
    /** Quieter facts last, such as who did it. */
    meta?: ReactNode;
    /** Something to do with the entry, at its right. */
    action?: ReactNode;
}

export interface TimelineDay {
    key: string;
    /** The day, already written out for reading, e.g. "Oct 30, 2026". */
    heading: string;
    entries: TimelineEntry[];
}

/**
 * Things that happened, grouped under the day they happened on, newest
 * first. The day is the heading; each entry hangs off a line down the side,
 * so a run of them on one day reads as one stretch of time.
 *
 * Unlike ActivityList, an entry can carry an action, for a record such as
 * a payment that can still be voided.
 */
export function Timeline({ days, empty }: { days: TimelineDay[]; empty?: ReactNode }) {
    if (days.length === 0) {
        return <p className="text-muted-foreground text-sm">{empty ?? 'Nothing has happened yet.'}</p>;
    }

    return (
        <div>
            {days.map((day) => (
                <section key={day.key} aria-label={day.heading}>
                    <h3 className="text-muted-foreground my-2 ps-2 text-xs font-medium uppercase first:mt-0">
                        {day.heading}
                    </h3>

                    <ol>
                        {day.entries.map((entry) => (
                            <li key={entry.key} className="group flex gap-x-3">
                                {/* The dot, and the line down to the next entry of the day. */}
                                <div className="after:bg-border relative after:absolute after:start-3.5 after:top-7 after:bottom-0 after:w-px after:-translate-x-[0.5px] group-last:after:hidden">
                                    <div className="relative z-10 flex size-7 items-center justify-center">
                                        <span className="bg-muted-foreground size-2 rounded-full" aria-hidden="true" />
                                    </div>
                                </div>

                                <div className="flex min-w-0 grow items-start justify-between gap-3 pt-0.5 pb-6">
                                    <div className="min-w-0 grow text-sm">
                                        <div className="text-foreground font-semibold">{entry.title}</div>
                                        {entry.body && <div className="text-muted-foreground mt-1">{entry.body}</div>}
                                        {entry.meta && <div className="text-muted-foreground mt-1.5 text-xs">{entry.meta}</div>}
                                    </div>
                                    {entry.action && <div className="shrink-0">{entry.action}</div>}
                                </div>
                            </li>
                        ))}
                    </ol>
                </section>
            ))}
        </div>
    );
}
