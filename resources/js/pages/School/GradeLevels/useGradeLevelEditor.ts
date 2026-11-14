import { router } from '@inertiajs/react';
import { useState } from 'react';
import { useUnsavedChangesGuard } from '../Fees/useUnsavedChangesGuard';
import { useRowSelection } from '../useRowSelection';
import { toGroupPayload, toGroupRows } from './levelRows';
import type { GroupProp } from './types';

/**
 * The state behind the Grade levels screen: the rows being edited, which
 * group is open, what the server said back, the save itself, and the
 * archive and restore actions.
 */
export function useGradeLevelEditor(categories: GroupProp[], submitUrl: string) {
    const [rows, setRows] = useState(() => toGroupRows(categories));
    /** What the server last held, for Discard to go back to. */
    const [base, setBase] = useState(categories);
    const [saved, setSaved] = useState(() => JSON.stringify(toGroupPayload(rows)));
    const selection = useRowSelection(rows, setRows);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);
    const dirty = JSON.stringify(toGroupPayload(rows)) !== saved;

    useUnsavedChangesGuard(dirty ? 1 : 0, 'change to the grade levels');

    /*
     * Start again from what the server now holds. A group added here has an
     * id only now, and posting it again without one would make a second
     * copy. The same group stays open if it is still there, or the one now
     * in its place.
     */
    const startFrom = (fresh: GroupProp[]) => {
        const place = rows.findIndex((row) => row.key === selection.selectedKey);
        const next = toGroupRows(fresh);
        const same = next.find((row) => row.key === selection.selectedKey);

        setErrors({});
        setRows(next);
        setBase(fresh);
        setSaved(JSON.stringify(toGroupPayload(next)));
        selection.select((same ?? next[place] ?? next[0])?.key ?? null);
    };

    const post = (url: string, data: { categories?: ReturnType<typeof toGroupPayload> }) => {
        setProcessing(true);
        router.post(url, data, {
            preserveScroll: true,
            onError: setErrors,
            onSuccess: (page) => startFrom(page.props.categories as GroupProp[]),
            onFinish: () => setProcessing(false),
        });
    };

    return {
        rows,
        setRows,
        selection,
        errors,
        processing,
        /** Whether anything on screen differs from what was last saved. */
        dirty,
        submit: () => post(submitUrl, { categories: toGroupPayload(rows) }),
        /** Drop every unsaved change and go back to what was last saved. */
        discard: () => startFrom(base),
        /**
         * Archive or restore one row. Only offered with nothing unsaved, so
         * rebuilding the rows from the answer loses no one's edits.
         */
        act: (url: string) => post(url, {}),
    };
}
