import { router } from '@inertiajs/react';
import { useEffect } from 'react';
import { nudgeUnsavedChangesBar } from '@/components/ui';

/**
 * Stops a screen with unsaved work on it from being left by accident.
 *
 * Two different ways out, so two listeners. Closing the tab or typing an
 * address is the browser's own warning, which cannot be worded. Clicking a
 * link inside the app never reaches that, so Inertia's `before` event is
 * asked as well, and only for page visits, or saving would be stopped by
 * the very guard that is protecting the save.
 */
export function useUnsavedChangesGuard(unsaved: number, what: string): void {
    useEffect(() => {
        if (unsaved === 0) {
            return;
        }

        const warnOnUnload = (event: BeforeUnloadEvent) => {
            event.preventDefault();
            // Browsers ignore anything written here and show their own
            // wording, but one of the two still has to be set.
            event.returnValue = '';
        };

        window.addEventListener('beforeunload', warnOnUnload);

        const stopWatching = router.on('before', (event) => {
            if (event.detail.visit.method !== 'get') {
                return;
            }

            // Where the save bar is showing, it shakes and the visit stops:
            // Discard or Save is the way on. A screen without one still asks.
            if (nudgeUnsavedChangesBar()) {
                return false;
            }

            return window.confirm(
                `You have ${unsaved} unsaved ${unsaved === 1 ? what : `${what}s`}. Leave anyway and lose ${unsaved === 1 ? 'it' : 'them'}?`,
            );
        });

        return () => {
            window.removeEventListener('beforeunload', warnOnUnload);
            stopWatching();
        };
    }, [unsaved, what]);
}
