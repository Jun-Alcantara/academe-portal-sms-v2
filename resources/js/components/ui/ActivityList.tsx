import type { ReactNode } from 'react';

export interface ActivityItem {
    id: string | number;
    /** What happened, e.g. "Changed roles". */
    title: string;
    /** Who did it. Left out where the body says it instead. */
    actor?: string;
    /** When, already written out for reading. */
    at: string;
    /** The detail, if the title does not say it all. */
    body?: ReactNode;
}

/**
 * A record of what happened, newest first, with a line down the side tying
 * the entries together.
 *
 * For reading back a history, not for anything that can be changed: there
 * are no actions on an entry, because a history that can be edited is not one.
 */
export function ActivityList({ items, empty }: { items: ActivityItem[]; empty?: ReactNode }) {
    if (items.length === 0) {
        return (
            <p className="text-muted-foreground text-sm">{empty ?? 'Nothing has happened yet.'}</p>
        );
    }

    return (
        <ol className="space-y-0">
            {items.map((item, index) => (
                <li key={item.id} className="relative flex gap-x-3 pb-5 last:pb-0">
                    {index < items.length - 1 && (
                        <span
                            className="bg-border absolute start-[0.3125rem] top-4 bottom-0 w-px"
                            aria-hidden="true"
                        />
                    )}

                    <span
                        className="bg-primary ring-card relative mt-1.5 size-2.5 shrink-0 rounded-full ring-4"
                        aria-hidden="true"
                    />

                    <div className="min-w-0 text-sm">
                        <p className="text-foreground">
                            <span className="font-medium">{item.title}</span>
                            {item.actor && (
                                <span className="text-muted-foreground"> by {item.actor}</span>
                            )}
                        </p>
                        {item.body && <div className="text-muted-foreground mt-0.5">{item.body}</div>}
                        <p className="text-muted-foreground-2 mt-0.5 text-xs">{item.at}</p>
                    </div>
                </li>
            ))}
        </ol>
    );
}
