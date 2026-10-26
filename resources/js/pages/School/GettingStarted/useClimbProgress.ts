import { useEffect, useState } from 'react';
import type { GettingStartedStep, StepKey } from './types';

/** What this person last saw on the card: how many steps were done, and which. */
interface Seen {
    count: number;
    keys: StepKey[];
}

/**
 * Works out what the card should play, from what this person saw last time.
 *
 * The climb only moves when progress rose since their last look: coming
 * back to the same count shows the finished picture, still. With nothing
 * remembered (a first visit, another browser, cleared storage) there is
 * nothing to compare with, so it shows where things stand, still, and
 * remembers that. When a step comes undone the lower count is simply shown
 * and remembered, so finishing it again plays the hop again.
 *
 * Remembered in this browser only, under a key naming the school and the
 * person. That is enough for a flourish: losing it costs one animation.
 *
 * Read once, when the card appears, so the card shown keeps its own story
 * even after the new count has been saved.
 *
 * @returns `previous`, the count to animate from (equal to the current one
 *   when nothing should move), and `justDone`, the steps finished since.
 */
export function useClimbProgress(
    storageKey: string,
    steps: GettingStartedStep[],
): { previous: number; justDone: StepKey[] } {
    const doneKeys = steps.filter((step) => step.done).map((step) => step.key);
    const [seen] = useState(() => readSeen(storageKey));
    const remembered = doneKeys.join(',');

    // Keyed on the joined list, so it is saved again only when what is done changes.
    useEffect(() => {
        const keys = remembered === '' ? [] : (remembered.split(',') as StepKey[]);

        writeSeen(storageKey, { count: keys.length, keys });
    }, [storageKey, remembered]);

    if (seen === null || doneKeys.length <= seen.count) {
        return { previous: doneKeys.length, justDone: [] };
    }

    return {
        previous: seen.count,
        justDone: doneKeys.filter((key) => !seen.keys.includes(key)),
    };
}

function readSeen(storageKey: string): Seen | null {
    try {
        const stored = window.localStorage.getItem(storageKey);
        const parsed: unknown = stored === null ? null : JSON.parse(stored);

        return isSeen(parsed) ? parsed : null;
    } catch {
        // Storage can be switched off or full. Then there is simply nothing to compare with.
        return null;
    }
}

function writeSeen(storageKey: string, seen: Seen): void {
    try {
        window.localStorage.setItem(storageKey, JSON.stringify(seen));
    } catch {
        // Not remembering only means the next visit shows the climb without motion.
    }
}

function isSeen(value: unknown): value is Seen {
    return (
        typeof value === 'object' &&
        value !== null &&
        typeof (value as Seen).count === 'number' &&
        Array.isArray((value as Seen).keys)
    );
}
