import { useEffect, useState } from 'react';
import { fillInOrder, type LineDraft, type OpenItem } from './types';

/**
 * The cashier's split of one payment: what it puts on each item, and which
 * of the plan's payments they ticked for the total to fill.
 *
 * Typing the total, or ticking a payment, fills the ticked payments top to
 * bottom, or every one from the top when none is ticked. The cashier sees
 * that first and can change any amount before saving.
 */
export function useSplit(items: OpenItem[], total: number) {
    const [chosenTerms, setChosenTerms] = useState<string[]>([]);
    const [lines, setLines] = useState<LineDraft[]>(() => fillInOrder(items, 0, []));

    /*
     * Once a payment is saved the items come back changed: start the next
     * one afresh. Keyed on what is owed rather than the list itself, so a
     * refused save, which sends the same items back, keeps the cashier's split.
     */
    const owing = items.map((item) => `${item.id}:${item.left}`).join(',');
    useEffect(() => {
        setChosenTerms([]);
        setLines(fillInOrder(items, 0, []));
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [owing]);

    /** Lays a new total over the payments ticked so far. */
    const fill = (newTotal: number) => setLines(fillInOrder(items, newTotal, chosenTerms));

    const chooseTerm = (key: string, chosen: boolean) => {
        const next = chosen ? [...chosenTerms, key] : chosenTerms.filter((candidate) => candidate !== key);

        setChosenTerms(next);
        setLines(fillInOrder(items, total, next));
    };

    return { lines, setLines, chosenTerms, chooseTerm, fill };
}
