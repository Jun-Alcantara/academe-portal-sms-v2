import type { RequestPayload } from '@inertiajs/core';
import { router } from '@inertiajs/react';
import { useState } from 'react';
import { useUnsavedChangesGuard } from '../../Fees/useUnsavedChangesGuard';
import type { PictureGroup } from './types';

/**
 * The form being built, and the three ways it leaves the screen: saved
 * live, saved as a draft, or the draft discarded.
 *
 * Each sends the version of the form the page was drawn from, and each
 * success brings back the form as the server now has it, so the screen
 * starts again from what was saved.
 */
export function useFormBuilder(
    saved: PictureGroup[],
    version: string,
    urls: { save: string; draft: string; discard: string },
) {
    const [groups, setGroups] = useState(saved);
    const [drawnFrom, setDrawnFrom] = useState(version);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);

    const changed = JSON.stringify(groups) !== JSON.stringify(saved);
    useUnsavedChangesGuard(changed ? 1 : 0, 'change to the admission form');

    const send = (url: string, data: Record<string, unknown>) => {
        setProcessing(true);
        // The picture is plain JSON; its interfaces just lack the index signature Inertia's type asks for.
        router.post(url, data as unknown as RequestPayload, {
            preserveScroll: true,
            onError: setErrors,
            onSuccess: (page) => {
                setGroups(page.props.groups as PictureGroup[]);
                setDrawnFrom(page.props.version as string);
                setErrors({});
            },
            onFinish: () => setProcessing(false),
        });
    };

    return {
        groups,
        errors,
        processing,
        changed,
        setGroups,
        setGroup: (next: PictureGroup) =>
            setGroups(groups.map((group) => (group.key === next.key ? next : group))),
        save: () => send(urls.save, { version: drawnFrom, groups }),
        saveDraft: () => send(urls.draft, { version: drawnFrom, groups }),
        /** Throws away the draft kept on the server. */
        discard: () => send(urls.discard, {}),
        /** Throws away the edits on screen, back to the form as loaded. */
        revert: () => {
            setGroups(saved);
            setErrors({});
        },
    };
}
