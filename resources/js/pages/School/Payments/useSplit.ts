import { useEffect, useState } from 'react';
import { fillInOrder, type LineDraft, type OpenItem } from './types';

/**
 * The cashier's split of one payment: what it puts on each item.
 *
 * It works both ways. Ticking an item, or a whole payment of the plan, or
 * changing an amount, works out the total received again. Typing the total
 * instead fills the items from the top, enrollment fees first, as a
 * shortcut. Either way the cashier sees the split before saving and the
 * server checks whatever is sent.
 */
export function useSplit(items: OpenItem[], onTotal: (total: number) => void) {
    const [lines, setLines] = useState<LineDraft[]>(() => fillInOrder(items, 0));

    /*
     * Once a payment is saved the items come back changed: start the next
     * one afresh. Keyed on what is owed rather than the list itself, so a
     * refused save, which sends the same items back, keeps the cashier's split.
     */
    const owing = items.map((item) => `${item.id}:${item.left}`).join(',');
    // eslint-disable-next-line react-hooks/exhaustive-deps
    useEffect(() => setLines(fillInOrder(items, 0)), [owing]);

    /** The cashier's own change to the lines: the total follows it. */
    const edit = (next: LineDraft[]) => {
        setLines(next);
        onTotal(next.reduce((sum, line) => sum + (line.ticked ? line.amount : 0), 0));
    };

    /** The total typed in: laid over the items from the top. */
    const fill = (total: number) => setLines(fillInOrder(items, total));

    /**
     * Ticks or unticks every item of one group: a payment of the plan, or a
     * fee item. A newly ticked item takes all that is left on it; one already
     * ticked keeps its amount.
     */
    const tickItems = (itemIds: number[], ticked: boolean) => {
        const left = new Map(items.filter((item) => itemIds.includes(item.id)).map((item) => [item.id, item.left]));

        edit(
            lines.map((line) => {
                const itemLeft = left.get(line.id);

                if (itemLeft === undefined) {
                    return line;
                }

                if (!ticked) {
                    return { ...line, ticked: false, amount: 0 };
                }

                return line.ticked && line.amount > 0 ? line : { ...line, ticked: true, amount: itemLeft };
            }),
        );
    };

    return { lines, edit, fill, tickItems };
}
