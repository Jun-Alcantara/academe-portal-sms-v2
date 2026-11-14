import { router } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import {
    newPaymentPlanRow,
    toPaymentPlanRows,
    toPaymentPlansPayload,
    type PaymentPlanProp,
    type PaymentPlanRow,
} from './types';

/**
 * What the payment plans screen is holding that the server has not seen.
 *
 * The same bargain as the fee items screen, so the two behave alike: the
 * server's answer is the list, edits are kept beside it one plan at a
 * time, and the Save button says how much work it is about to write.
 */
export function usePaymentPlanDrafts(
    plans: PaymentPlanProp[],
    saveUrl: string,
    /** The year the dates on screen are for, or null when there is none. */
    schoolYearId: number | null,
) {
    const saved = useMemo(() => toPaymentPlanRows(plans), [plans]);

    /*
     * A school with no plans yet starts on one blank plan, open and ready to
     * name, rather than an empty panel asking them to press Add first. It is
     * not counted as a change until something is typed into it, so leaving
     * the page without touching it asks nothing and saves nothing.
     */
    const [starter] = useState<PaymentPlanRow | null>(() =>
        saved.length === 0 ? newPaymentPlanRow() : null,
    );
    const [untouchedKey, setUntouchedKey] = useState<string | null>(starter?.key ?? null);

    const [drafts, setDrafts] = useState<Record<string, PaymentPlanRow>>(() =>
        starter === null ? {} : { [starter.key]: starter },
    );
    // The first plan opens on arrival, so the screen never starts on an empty panel.
    const [selectedKey, setSelectedKey] = useState<string | null>(
        () => starter?.key ?? saved[0]?.key ?? null,
    );
    const [focusKey, setFocusKey] = useState<string | null>(starter?.key ?? null);
    const [processing, setProcessing] = useState(false);

    /*
     * The server answers a refused save with errors keyed by where each
     * plan sat in what was sent, such as plans.2.payments.1.name. That tells us
     * nothing on its own, so the order sent is kept beside them.
     */
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [sentOrder, setSentOrder] = useState<string[]>([]);

    const rows = useMemo(() => {
        const edited = saved.map((row) => drafts[row.key] ?? row);
        const added = Object.values(drafts).filter((draft) => draft.id === null);

        return [...edited, ...added];
    }, [saved, drafts]);

    const dirty = Object.values(drafts).filter((row) => row.key !== untouchedKey);
    const added = dirty.filter((row) => row.id === null).length;

    const errorsFor = (key: string): Record<string, string> => {
        const at = sentOrder.indexOf(key);

        if (at === -1) {
            return {};
        }

        const prefix = `plans.${at}.`;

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
            { school_year_id: schoolYearId, plans: toPaymentPlansPayload(dirty) },
            {
                preserveScroll: true,
                // Kept, so a refused save leaves every box as it was typed.
                preserveState: true,
                onError: (refused) => {
                    setErrors(refused);

                    // Straight to the first thing it complained about.
                    const first = Number(Object.keys(refused)[0]?.split('.')[1]);

                    if (!Number.isNaN(first) && sent[first]) {
                        setSelectedKey(sent[first]);
                    }
                },
                onSuccess: () => {
                    setErrors({});
                    setSentOrder([]);
                    setDrafts({});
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
        updated: dirty.length - added,
        unsaved: dirty.length,
        errorsFor,

        isDirty: (row: PaymentPlanRow) => drafts[row.key] !== undefined && row.key !== untouchedKey,
        hasError: (row: PaymentPlanRow) => keysWithErrors.has(row.key),

        select(key: string) {
            setSelectedKey(key);
            setFocusKey(null);
        },

        edit(row: PaymentPlanRow) {
            setDrafts({ ...drafts, [row.key]: row });

            if (row.key === untouchedKey) {
                setUntouchedKey(null);
            }
        },

        /** A blank plan, or a ready-made one such as Monthly, which needs no name typed. */
        add(ready?: PaymentPlanRow) {
            const row = ready ?? newPaymentPlanRow();

            setDrafts({ ...drafts, [row.key]: row });
            setSelectedKey(row.key);
            setFocusKey(ready ? null : row.key);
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

        /** Drops a plan that was never saved. Nothing can rely on it. */
        drop(row: PaymentPlanRow) {
            const { [row.key]: _dropped, ...rest } = drafts;

            setDrafts(rest);
            setSelectedKey(null);
        },

        removed(row: PaymentPlanRow) {
            const { [row.key]: _dropped, ...rest } = drafts;

            setDrafts(rest);
            setSelectedKey(null);
        },
    };
}
