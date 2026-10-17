import type { ReactNode } from 'react';

/**
 * A short list beside the thing it is a list of.
 *
 * For editing a set of groups that each hold a few items — terms inside a
 * set of terms, grade levels inside a group. The alternative is a card
 * holding cards, which reads as clutter and gives the eye no idea which part
 * it is meant to be working on.
 *
 * Side by side only once there is room. Narrow screens stack it, list above
 * detail, which is the same order anyone reads it in anyway.
 */
export function MasterDetail({ list, detail }: { list: ReactNode; detail: ReactNode }) {
    return (
        <div className="grid gap-6 lg:grid-cols-[17rem_1fr]">
            <div className="min-w-0">{list}</div>
            <div className="min-w-0">{detail}</div>
        </div>
    );
}

/**
 * What the detail side shows when there is nothing selected — usually
 * because nothing has been added yet.
 */
export function MasterDetailEmpty({ children }: { children: ReactNode }) {
    return (
        <div className="border-border text-muted-foreground flex min-h-48 items-center justify-center rounded-2xl border border-dashed px-6 text-center text-sm">
            {children}
        </div>
    );
}
