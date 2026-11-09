import { useState } from 'react';
import { SearchableSelect } from '@/components/ui';
import { describeAddableItem, type AddableItem } from './types';

/**
 * The box that puts another fee item on a grade level's list.
 *
 * Cleared the moment something is picked, so it reads "Add what this
 * level pays for" again rather than holding the last answer, which looks
 * like a filter, not an action.
 */
export function AddToGradeLevel({
    addable,
    hasRows,
    nameOf,
    onAdd,
}: {
    /** What the grade level could still be given, as whole fee items. */
    addable: AddableItem[];
    /** Whether the level already pays for something, for the empty message. */
    hasRows: boolean;
    nameOf: (categoryId: number | null) => string;
    onAdd: (item: AddableItem) => void;
}) {
    const [picked, setPicked] = useState('');

    return (
        <span className="block w-52">
            <SearchableSelect
                value={picked}
                options={addable.map((item) => ({
                    value: String(item.feeItemId),
                    label: item.name,
                    hint: describeAddableItem(item, nameOf),
                }))}
                placeholder="Add what this level pays for"
                searchPlaceholder="Search fee items…"
                emptyMessage={
                    addable.length === 0 && hasRows
                        ? 'Everything you charge for is already on this list.'
                        : 'Nothing to add. Write down your fee items first.'
                }
                onChange={(key) => {
                    const item = addable.find((candidate) => String(candidate.feeItemId) === key);

                    if (item) {
                        onAdd(item);
                        setPicked('');
                    }
                }}
            />
        </span>
    );
}
