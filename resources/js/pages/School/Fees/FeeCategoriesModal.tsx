import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Alert, Button, Modal, closeOverlay, usePrelineInit } from '@/components/ui';
import { NameRows } from '../NameRows';
import type { Row } from '../rows';
import type { CategoryRow } from './types';

export const FEE_CATEGORIES_MODAL = 'fee-categories';

/**
 * How the school groups what it charges for — Tuition, Miscellaneous,
 * Other fees, in its own words and its own order.
 *
 * A box rather than a screen of its own. It is a short list that exists
 * only to organise the one behind it, and a menu entry for it would read
 * as a third thing to set up when it is really part of the first.
 *
 * Saved whole: every group is on screen at once and they are dragged as a
 * set, so the box is the thing that says what the list is.
 */
export function FeeCategoriesModal({
    categories,
    saveUrl,
}: {
    categories: CategoryRow[];
    saveUrl: string;
}) {
    usePrelineInit();

    const [rows, setRows] = useState<CategoryRow[]>(categories);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);

    /*
     * The box stays mounted whether it is open or not, so what it holds
     * has to be put back in step once the server has a new answer —
     * otherwise reopening it shows the list as it was before the last save.
     */
    useEffect(() => setRows(categories), [categories]);

    /*
     * Groups about to be dropped, and how many fee items go with them.
     * Counted against what the server last sent, because a group added and
     * removed again in the same sitting never held anything.
     */
    const orphaned = categories
        .filter((saved) => !rows.some((row) => row.id === saved.id))
        .reduce((total, saved) => total + saved.itemCount, 0);

    const save = () => {
        setProcessing(true);
        router.post(
            saveUrl,
            { categories: rows.map((row) => ({ id: row.id, name: row.name })) },
            {
                preserveScroll: true,
                preserveState: true,
                onError: setErrors,
                // Closed here and not by the button, so a refused save
                // leaves the box open with its complaint on show.
                onSuccess: () => {
                    setErrors({});
                    closeOverlay(FEE_CATEGORIES_MODAL);
                },
                onFinish: () => setProcessing(false),
            },
        );
    };

    return (
        <Modal
            id={FEE_CATEGORIES_MODAL}
            title="Fee groups"
            description="How your fee items are grouped. Drag to put them in the order you want them read."
            footer={
                <>
                    <Button variant="secondary" data-hs-overlay={`#${FEE_CATEGORIES_MODAL}`}>
                        Cancel
                    </Button>
                    <Button onClick={save} disabled={processing}>
                        {processing ? 'Saving…' : 'Save groups'}
                    </Button>
                </>
            }
        >
            {orphaned > 0 && (
                <div className="mb-4">
                    <Alert tone="warning" title="Some fee items will lose their group">
                        {orphaned} {orphaned === 1 ? 'fee item moves' : 'fee items move'} to Not
                        grouped. Nothing else about them changes, and you can group them again
                        whenever you like.
                    </Alert>
                </div>
            )}

            <NameRows
                rows={rows}
                onChange={(next) => setRows(next.map(asCategory))}
                label="Fee groups"
                placeholder="Miscellaneous"
                addLabel="Add a group"
                error={errors.categories}
            />

            <GroupErrors errors={errors} />
        </Modal>
    );
}

/** Whatever the server said about a particular group's name. */
function GroupErrors({ errors }: { errors: Record<string, string> }) {
    const named = Object.entries(errors).filter(([key]) => key.startsWith('categories.'));

    return (
        <>
            {named.map(([key, message]) => (
                <p key={key} className="text-destructive mt-2 text-xs">
                    {message}
                </p>
            ))}
        </>
    );
}

/**
 * A row back from NameRows, which knows nothing about how many fee items
 * sit under it. One just added holds none, which is true.
 */
function asCategory(row: Row): CategoryRow {
    return { ...row, itemCount: (row as Partial<CategoryRow>).itemCount ?? 0 };
}
