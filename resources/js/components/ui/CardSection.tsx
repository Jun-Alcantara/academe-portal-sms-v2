import type { ReactNode } from 'react';

/**
 * One titled part of a card, for a card that holds several: a small heading
 * above its content, and a hairline between it and the part above.
 *
 * Parts of one card rather than cards inside a card, so their headings and
 * content all start on the same edge and read as one column. The first part
 * has no line above it. Put the parts in a parent with `space-y-5`.
 */
export function CardSection({
    title,
    aside,
    children,
}: {
    title: ReactNode;
    /** A quiet note on the right of the heading, such as a status or a plan. */
    aside?: ReactNode;
    children: ReactNode;
}) {
    return (
        <section className="border-card-divider border-t pt-5 first:border-t-0 first:pt-0">
            <div className="mb-3 flex items-baseline justify-between gap-4">
                <h3 className="text-foreground text-sm font-semibold">{title}</h3>
                {aside && <span className="text-muted-foreground text-sm">{aside}</span>}
            </div>
            {children}
        </section>
    );
}
