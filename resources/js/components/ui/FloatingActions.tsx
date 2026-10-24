import type { ReactNode } from 'react';

/**
 * A page's main actions, such as Save, floating at the bottom centre of the
 * screen while the page scrolls, so they are never a long scroll away.
 *
 * Sticky, not fixed: once the page reaches its end, the bar settles into
 * its own place below the content instead of covering the last of it. Put
 * it last on the page.
 */
export function FloatingActions({ children }: { children: ReactNode }) {
    return (
        <div className="pointer-events-none sticky bottom-4 z-40 flex justify-center">
            <div className="bg-card ring-card-line pointer-events-auto flex flex-wrap items-center justify-center gap-3 rounded-2xl px-4 py-3 shadow-lg ring-1">
                {children}
            </div>
        </div>
    );
}
