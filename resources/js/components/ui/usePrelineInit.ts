import { useEffect } from 'react';

/**
 * Preline's components are plain JavaScript: it scans the DOM once and wires up
 * whatever it finds. React renders after that scan, and Inertia swaps pages
 * without a reload, so anything Preline-driven has to be re-initialised by hand.
 *
 * `resources/js/app.tsx` covers navigation between pages. This covers a single
 * page whose markup changes after it has mounted.
 *
 * Pass values that change the markup as `deps`.
 */
export function usePrelineInit(deps: unknown[] = []) {
    useEffect(() => {
        const id = window.setTimeout(() => window.HSStaticMethods.autoInit(), 50);

        return () => window.clearTimeout(id);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, deps);
}
