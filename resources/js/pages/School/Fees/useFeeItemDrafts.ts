import { router } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import {
    newFeeItemRow,
    toFeeItemRows,
    toFeeItemsPayload,
    type FeeItemProp,
    type FeeItemRow,
} from './types';

/**
 * What the fee items screen is holding that the server has not seen yet.
 *
 * The server's answer is the list. Edits in progress are kept apart from
 * it, one entry per item touched, so clicking onto another item loses
 * nothing, and so the Save button can say exactly how much work it is
 * about to write before anyone presses it.
 *
 * What gets sent is those edits and nothing else. The list runs to tens or
 * hundreds and the screen searches through it, so sending all of it back
 * would mean rewriting rows nobody has looked at.
 */
export function useFeeItemDrafts(
    items: FeeItemProp[],
    saveUrl: string,
    /**
     * The item that opens on arrival: the one the list draws first, which
     * only the screen knows, since the list is grouped and sorted there.
     */
    firstShown: (rows: FeeItemRow[]) => string | null,
) {
    const saved = useMemo(() => toFeeItemRows(items), [items]);

    const [drafts, setDrafts] = useState<Record<string, FeeItemRow>>({});
    const [selectedKey, setSelectedKey] = useState<string | null>(() => firstShown(saved));
    const [focusKey, setFocusKey] = useState<string | null>(null);
    const [processing, setProcessing] = useState(false);

    /*
     * The server answers a refused save with errors keyed by where each
     * item sat in what was sent, such as items.2.name. That tells us nothing on
     * its own, so the order sent is kept beside them to read them back.
     */
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [sentOrder, setSentOrder] = useState<string[]>([]);

    /** Every item as the screen has it: the server's, with edits over the top. */
    const rows = useMemo(() => {
        const edited = saved.map((row) => drafts[row.key] ?? row);
        const added = Object.values(drafts).filter((draft) => draft.id === null);

        return [...edited, ...added];
    }, [saved, drafts]);

    const dirty = Object.values(drafts);
    const added = dirty.filter((row) => row.id === null).length;
    const updated = dirty.length - added;

    const errorsFor = (key: string): Record<string, string> => {
        const at = sentOrder.indexOf(key);

        if (at === -1) {
            return {};
        }

        const prefix = `items.${at}.`;

        return Object.fromEntries(
            Object.entries(errors)
                .filter(([field]) => field.startsWith(prefix))
                .map(([field, message]) => [field.slice(prefix.length), message]),
        );
    };

    const keysWithErrors = new Set(
        Object.keys(errors)
            .map((field) => Number(field.split('.')[1]))
            .filter((at) => !Number.isNaN(at))
            .map((at) => sentOrder[at])
            .filter(Boolean),
    );

    const save = () => {
        if (dirty.length === 0) {
            return;
        }

        const sent = dirty.map((row) => row.key);
        setSentOrder(sent);
        setProcessing(true);

        router.post(
            saveUrl,
            { items: toFeeItemsPayload(dirty) },
            {
                preserveScroll: true,
                // Kept, so a refused save leaves every box as it was typed.
                preserveState: true,
                onError: (refused) => {
                    setErrors(refused);

                    // Straight to the first thing it complained about,
                    // which may be under a heading you cannot see.
                    const first = Number(Object.keys(refused)[0]?.split('.')[1]);

                    if (!Number.isNaN(first) && sent[first]) {
                        setSelectedKey(sent[first]);
                    }
                },
                onSuccess: () => {
                    setErrors({});
                    setSentOrder([]);
                    setDrafts({});

                    /*
                     * Everything that was new has come back under a key of
                     * its own, so a selection pointing at one of the old
                     * keys now points at nothing. The list is the right
                     * place to be after saving all of it.
                     */
                    setSelectedKey((current) =>
                        current !== null && drafts[current]?.id === null ? null : current,
                    );
                },
                onFinish: () => setProcessing(false),
            },
        );
    };

    return {
        rows,
        selected: rows.find((row) => row.key === selectedKey) ?? null,
        selectedKey,
        focusKey,
        processing,
        added,
        updated,
        unsaved: dirty.length,
        errorsFor,

        isDirty: (row: FeeItemRow) => drafts[row.key] !== undefined,
        hasError: (row: FeeItemRow) => keysWithErrors.has(row.key),

        select(key: string) {
            setSelectedKey(key);
            setFocusKey(null);
        },

        edit(row: FeeItemRow) {
            setDrafts({ ...drafts, [row.key]: row });
        },

        add(categoryId: number | null) {
            const row = newFeeItemRow(categoryId);

            setDrafts({ ...drafts, [row.key]: row });
            setSelectedKey(row.key);
            setFocusKey(row.key);
        },

        save,

        /** Puts everything back as the server has it. */
        discardAll() {
            const wasNew = selectedKey !== null && drafts[selectedKey]?.id === null;

            setDrafts({});
            setErrors({});
            setSentOrder([]);

            if (wasNew) {
                setSelectedKey(null);
            }
        },

        /** Drops one item that was never saved. Nothing can rely on it. */
        drop(row: FeeItemRow) {
            const { [row.key]: _dropped, ...rest } = drafts;

            setDrafts(rest);
            setSelectedKey(null);
        },

        removed(row: FeeItemRow) {
            const { [row.key]: _dropped, ...rest } = drafts;

            setDrafts(rest);
            setSelectedKey(null);
        },

    };
}
