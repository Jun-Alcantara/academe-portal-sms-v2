import { useEffect, useLayoutEffect, useRef, useState } from 'react';

/**
 * Slides table rows to their new places when their order changes, rather
 * than letting them jump, so a person can see where a row went.
 *
 * Each row's position is noted after every render. When the order is
 * different from last time, every row that moved is drawn back where it
 * was and eased into its new place. Positions are measured within the
 * table, so scrolling the page between two changes never reads as a move.
 *
 * Uses the browser's own animation, with nothing to install, and does
 * nothing at all for someone who has asked their device for less motion.
 *
 * Hand the returned function each row's key as its `ref`.
 */
export function useRowMoves(order: string[]) {
    const rows = useRef(new Map<string, HTMLElement>());
    const tops = useRef(new Map<string, number>());
    const lastOrder = useRef(order.join('|'));

    useLayoutEffect(() => {
        const now = order.join('|');
        const reordered = now !== lastOrder.current;
        const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        rows.current.forEach((row, key) => {
            const top = row.offsetTop;
            const before = tops.current.get(key);

            if (reordered && !calm && before !== undefined && before !== top) {
                row.animate(
                    [{ transform: `translateY(${before - top}px)` }, { transform: 'translateY(0)' }],
                    { duration: 400, easing: 'cubic-bezier(0.2, 0.8, 0.2, 1)' },
                );
            }

            tops.current.set(key, top);
        });

        // Forget rows that have left the table.
        tops.current.forEach((_, key) => rows.current.has(key) || tops.current.delete(key));
        lastOrder.current = now;
    });

    return (key: string) => (row: HTMLElement | null) => {
        if (row) {
            rows.current.set(key, row);
        } else {
            /* React swaps a row's ref on every render, calling the old one
               with null first, so only the element is let go here. Its last
               position is kept until the row is gone for good. */
            rows.current.delete(key);
        }
    };
}

/**
 * Which rows were just moved by a tick, for a couple of seconds, so they
 * can be lit up and say where they went. Fades on its own.
 */
export function useJustMoved() {
    const [moved, setMoved] = useState<{ keys: string[]; toTop: boolean } | null>(null);

    useEffect(() => {
        if (moved === null) {
            return;
        }

        const id = window.setTimeout(() => setMoved(null), 2000);

        return () => window.clearTimeout(id);
    }, [moved]);

    return {
        mark: (keys: string[], toTop: boolean) => setMoved({ keys, toTop }),
        isMoved: (key: string) => moved?.keys.includes(key) ?? false,
        /** Whether the rows lit up went to the top, rather than back down. */
        wentToTop: moved?.toTop ?? false,
    };
}
