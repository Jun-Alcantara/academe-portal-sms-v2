import { useCallback, useState } from 'react';

/** Where the choice is kept, so it survives both page changes and visits. */
const STORAGE_KEY = 'sms.side-menu';

/** Tailwind's `md`. Below it the menu lies over the page instead of beside it. */
const WIDE_SCREEN = 768;

function readInitialState(): boolean {
    if (typeof window === 'undefined') {
        return false;
    }

    /*
     * A phone has no room for a menu next to the page, so a small screen
     * always starts with it out of the way. The saved choice is the one made
     * on a wide screen, and only a wide screen reads it back.
     */
    if (window.innerWidth < WIDE_SCREEN) {
        return true;
    }

    return window.localStorage.getItem(STORAGE_KEY) === 'collapsed';
}

/** Remembers whether the side menu is narrowed to a rail. */
export function useSidebarState() {
    const [collapsed, setCollapsed] = useState(readInitialState);

    const toggle = useCallback(() => {
        setCollapsed((current) => {
            const next = !current;

            // Only a wide screen writes, for the same reason only a wide
            // screen reads: closing it on a phone is not a lasting choice.
            if (window.innerWidth >= WIDE_SCREEN) {
                window.localStorage.setItem(STORAGE_KEY, next ? 'collapsed' : 'expanded');
            }

            return next;
        });
    }, []);

    return { collapsed, toggle };
}
