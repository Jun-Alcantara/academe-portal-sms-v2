import type { ReactNode } from 'react';

/**
 * A short list beside the thing it is a list of, on one surface.
 *
 * For editing a set of groups that each hold a few items — terms inside a set
 * of terms, grade levels inside a group. The alternative is a card holding
 * cards, which reads as clutter and gives the eye no idea which level it is
 * meant to be working on.
 *
 * One card, divided, rather than two sitting side by side: the list and the
 * thing it is showing are one job, and a line says that better than a gap.
 *
 * Side by side only once there is room. Narrow screens stack it, list above
 * detail, and the divider turns with it.
 */
export function MasterDetail({ list, detail }: { list: ReactNode; detail: ReactNode }) {
    return (
        <div className="bg-card ring-card-line overflow-hidden rounded-2xl shadow-xs ring-1">
            <div className="grid lg:grid-cols-[17rem_1fr]">
                <div className="border-card-divider min-w-0 border-b lg:border-b-0 lg:border-e">
                    {list}
                </div>
                <div className="min-w-0">{detail}</div>
            </div>
        </div>
    );
}

/**
 * One side of a MasterDetail. Takes a heading and actions the same way a Card
 * does, so the two read alike wherever they sit next to each other.
 */
export function MasterDetailPane({
    title,
    actions,
    children,
}: {
    title?: ReactNode;
    /** Buttons shown on the right of the heading. */
    actions?: ReactNode;
    children: ReactNode;
}) {
    const hasHeader = Boolean(title || actions);

    return (
        <div className="p-5">
            {hasHeader && (
                <div className="mb-4 flex items-start justify-between gap-4">
                    {title && (
                        <h3 className="text-foreground min-w-0 truncate text-[0.9375rem] leading-6 font-semibold">
                            {title}
                        </h3>
                    )}
                    {actions && (
                        <div className="flex shrink-0 items-center gap-1.5">{actions}</div>
                    )}
                </div>
            )}

            <div className="text-foreground text-sm">{children}</div>
        </div>
    );
}

/**
 * What the detail side shows when there is nothing selected — usually
 * because nothing has been added yet. No border of its own: the card around
 * it is the surface.
 */
export function MasterDetailEmpty({ children }: { children: ReactNode }) {
    return (
        <div className="text-muted-foreground flex min-h-56 items-center justify-center px-8 py-10 text-center text-sm">
            {children}
        </div>
    );
}
