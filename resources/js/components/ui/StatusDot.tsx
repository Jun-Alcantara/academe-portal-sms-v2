import type { ReactNode } from 'react';

export type StatusTone = 'success' | 'warning' | 'error' | 'info' | 'neutral';

/*
 * The same colours as Badge, on a dot. Preline's token set has none for
 * success or warning, so those two use Tailwind's own palette, with dark
 * values that stay readable on a dark card.
 */
const tones: Record<StatusTone, string> = {
    success: 'bg-emerald-500 dark:bg-emerald-400',
    warning: 'bg-amber-500 dark:bg-amber-400',
    error: 'bg-destructive',
    info: 'bg-primary',
    neutral: 'bg-muted-foreground',
};

/**
 * A status as a small coloured dot and its name, e.g. "● Submitted".
 * Quieter than a Badge, for a column of statuses where a pill on every row
 * would outweigh the rows themselves. The name is always written out, so
 * the colour is never the only way to tell.
 */
export function StatusDot({
    tone = 'neutral',
    children,
}: {
    tone?: StatusTone;
    children: ReactNode;
}) {
    return (
        <span className="text-foreground inline-flex items-center gap-1.5 text-sm whitespace-nowrap">
            <span className={`size-2 shrink-0 rounded-full ${tones[tone]}`} aria-hidden="true" />
            {children}
        </span>
    );
}
