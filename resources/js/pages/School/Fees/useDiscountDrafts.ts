import { router } from '@inertiajs/react';
import { useRef, useState } from 'react';
import { asPayload, asRow, differs, type DiscountProp, type DiscountRow } from './discountTypes';

/**
 * The discounts screen's working copy: the list as the person has left it,
 * which one is open, and what the last save complained about.
 *
 * Saved whole, like fee groups. Every discount is on screen at once, the
 * order is part of what is saved, and a short list sent in full is the
 * only way the server can tell a dragged row from an edited one.
 */
export function useDiscountDrafts(saved: DiscountProp[], saveUrl: string) {
    const [rows, setRows] = useState<DiscountRow[]>(() => saved.map(asRow));
    const [selectedKey, setSelectedKey] = useState<string | null>(rows[0]?.key ?? null);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);
    const [focusKey, setFocusKey] = useState<string | null>(null);
    const nextKey = useRef(0);

    const unsaved = differs(rows, saved);
    const selected = rows.find((row) => row.key === selectedKey) ?? null;

    const add = () => {
        const key = `new-${nextKey.current++}`;
        setRows((current) => [
            ...current,
            { key, id: null, name: '', kind: 'percentage', amount: null, feeItemIds: [] },
        ]);
        setSelectedKey(key);
        setFocusKey(key);
    };

    const edit = (changed: DiscountRow) =>
        setRows((current) => current.map((row) => (row.key === changed.key ? changed : row)));

    const remove = (gone: DiscountRow) => {
        const index = rows.findIndex((row) => row.key === gone.key);
        const rest = rows.filter((row) => row.key !== gone.key);
        setRows(rest);
        setSelectedKey(rest[Math.min(index, rest.length - 1)]?.key ?? null);
    };

    /** The complaints about one discount, keyed by field. */
    const errorsFor = (key: string): Record<string, string> => {
        const index = rows.findIndex((row) => row.key === key);
        const prefix = `discounts.${index}.`;

        return Object.fromEntries(
            Object.entries(errors)
                .filter(([field]) => field.startsWith(prefix))
                .map(([field, message]) => [field.slice(prefix.length).split('.')[0], message]),
        );
    };

    const save = () => {
        setProcessing(true);
        router.post(saveUrl, asPayload(rows), {
            preserveScroll: true,
            // Kept, so a refused save leaves every box as it was typed.
            preserveState: true,
            onError: setErrors,
            /*
             * Back in step with what the server now holds, keeping the same
             * row open. New rows have ids now, so their keys change.
             */
            onSuccess: (page) => {
                const fresh = (page.props.discounts as DiscountProp[]).map(asRow);
                const openIndex = rows.findIndex((row) => row.key === selectedKey);

                setRows(fresh);
                setSelectedKey(fresh[openIndex]?.key ?? fresh[0]?.key ?? null);
                setErrors({});
            },
            onFinish: () => setProcessing(false),
        });
    };

    const discard = () => {
        setRows(saved.map(asRow));
        setErrors({});
        setSelectedKey(saved[0] ? `saved-${saved[0].id}` : null);
    };

    return {
        rows,
        setRows,
        selected,
        selectedKey,
        select: setSelectedKey,
        focusKey,
        unsaved,
        processing,
        add,
        edit,
        remove,
        save,
        discard,
        errorsFor,
        hasError: (key: string) => Object.keys(errorsFor(key)).length > 0,
    };
}
