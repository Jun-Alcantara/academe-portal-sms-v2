import type { ReactNode } from 'react';

/** One group of components on the showcase. The id is what the sidebar jumps to. */
export function Section({
    id,
    title,
    description,
    children,
}: {
    id: string;
    title: string;
    description: string;
    children: ReactNode;
}) {
    return (
        <section id={id} className="scroll-mt-28">
            <h2 className="text-foreground text-lg font-semibold">{title}</h2>
            <p className="text-muted-foreground mt-1 text-sm">{description}</p>
            <div className="mt-5 space-y-6">{children}</div>
        </section>
    );
}

/**
 * One component on display, labelled with the name a screen refers to it by.
 * The name shown here is the name used when asking for it.
 */
export function Specimen({
    name,
    note,
    children,
}: {
    name: string;
    note?: string;
    children: ReactNode;
}) {
    return (
        <div>
            <div className="mb-2 flex flex-wrap items-baseline gap-x-2">
                <h3 className="text-foreground font-mono text-xs font-semibold">{name}</h3>
                {note && <p className="text-muted-foreground text-xs">{note}</p>}
            </div>

            <div className="bg-background ring-border rounded-xl p-4 ring-1">{children}</div>
        </div>
    );
}

/** Lays specimens of one component out in a row that wraps. */
export function Row({ children }: { children: ReactNode }) {
    return <div className="flex flex-wrap items-center gap-3">{children}</div>;
}
