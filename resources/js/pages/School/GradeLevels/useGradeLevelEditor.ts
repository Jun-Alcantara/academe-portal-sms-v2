import { router } from '@inertiajs/react';
import { useState } from 'react';
import { useUnsavedChangesGuard } from '../Fees/useUnsavedChangesGuard';
import { useRowSelection } from '../useRowSelection';
import { toGroupPayload, toGroupRows } from './gradeLevelRows';
import type { GroupProp } from './types';

/**
 * The state behind the Grade levels screen: the rows being edited, which
 * group is open, what the server said back, and the save itself.
 */
export function useGradeLevelEditor(categories: GroupProp[], submitUrl: string) {
    const [rows, setRows] = useState(() => toGroupRows(categories));
    const [saved, setSaved] = useState(() => JSON.stringify(toGroupPayload(rows)));
    const selection = useRowSelection(rows, setRows);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);

    useUnsavedChangesGuard(
        JSON.stringify(toGroupPayload(rows)) === saved ? 0 : 1,
        'change to the grade levels',
    );

    const submit = () => {
        const place = rows.findIndex((row) => row.key === selection.selectedKey);

        setProcessing(true);
        router.post(
            submitUrl,
            { categories: toGroupPayload(rows) },
            {
                preserveScroll: true,
                onError: setErrors,
                onSuccess: (page) => {
                    /*
                     * Start again from what the server now holds. A group
                     * added here has an id only now, and posting it again
                     * without one would make a second copy.
                     */
                    const fresh = toGroupRows(page.props.categories as GroupProp[]);

                    setErrors({});
                    setRows(fresh);
                    setSaved(JSON.stringify(toGroupPayload(fresh)));
                    selection.select((fresh[place] ?? fresh[0])?.key ?? null);
                },
                onFinish: () => setProcessing(false),
            },
        );
    };

    return { rows, setRows, selection, errors, processing, submit };
}
