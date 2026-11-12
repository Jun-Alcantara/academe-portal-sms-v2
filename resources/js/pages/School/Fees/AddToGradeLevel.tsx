import { useState } from 'react';
import { Button, Checkbox, Modal, SearchInput } from '@/components/ui';
import { PlusIcon } from '../icons';
import { AddedFeeItem } from './AddedFeeItem';
import { describeAddableItem, type AddableItem } from './types';

/** The box listing every fee item, to tick the ones a grade level pays for. */
const ADD_MODAL = 'schedule-add-fees';

/**
 * "Add fees": every fee item in one box, with a search on top. Tick what
 * this grade level pays for and press Add; the box closes and the rows
 * appear in the table. Whatever is already on the list shows too, with
 * Remove beside it, so the box is the whole answer to "what does this
 * level pay for". Nothing is written until Save.
 */
export function AddToGradeLevel({
    levelName,
    addable,
    added,
    nameOf,
    onAdd,
    onRemove,
}: {
    levelName: string;
    /** What the grade level could still be given, as whole fee items. */
    addable: AddableItem[];
    /** What it pays for already, as whole fee items. */
    added: AddableItem[];
    nameOf: (categoryId: number | null) => string;
    onAdd: (items: AddableItem[]) => void;
    onRemove: (item: AddableItem) => void;
}) {
    const [search, setSearch] = useState('');
    const [ticked, setTicked] = useState<Set<number>>(new Set());

    /* Every word typed has to appear in the name, in any order. */
    const words = search.toLowerCase().split(/\s+/).filter(Boolean);
    const matches = (item: AddableItem) =>
        words.every((word) => item.name.toLowerCase().includes(word));
    const shown = [
        ...addable.map((item) => ({ item, isAdded: false })),
        ...added.map((item) => ({ item, isAdded: true })),
    ]
        .filter(({ item }) => matches(item))
        .sort((a, b) => a.item.name.localeCompare(b.item.name, undefined, { numeric: true }));

    const chosen = addable.filter((item) => ticked.has(item.feeItemId));

    const toggle = (id: number) => {
        const next = new Set(ticked);
        next[next.has(id) ? 'delete' : 'add'](id);
        setTicked(next);
    };

    return (
        <>
            <Button type="button" size="sm" data-hs-overlay={`#${ADD_MODAL}`}>
                <PlusIcon />
                Add fees
            </Button>

            <Modal
                id={ADD_MODAL}
                title={`Add fees to ${levelName}`}
                description="Tick everything this level pays for. Nothing is saved until you press Save."
                footer={
                    <>
                        <Button variant="secondary" data-hs-overlay={`#${ADD_MODAL}`}>
                            Cancel
                        </Button>
                        <Button
                            disabled={chosen.length === 0}
                            data-hs-overlay={`#${ADD_MODAL}`}
                            onClick={() => {
                                onAdd(chosen);
                                setTicked(new Set());
                                setSearch('');
                            }}
                        >
                            {chosen.length === 0 ? 'Add' : `Add ${chosen.length}`}
                        </Button>
                    </>
                }
            >
                {addable.length + added.length === 0 ? (
                    <p className="text-muted-foreground text-sm">
                        Nothing to add. Write down your fee items first.
                    </p>
                ) : (
                    <>
                        <SearchInput
                            fullWidth
                            aria-label="Search fee items"
                            placeholder="Search fee items"
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                        />

                        <ul
                            className="divide-card-divider scrollbar-slim mt-3 max-h-80 divide-y overflow-y-auto"
                            aria-label="Fee items"
                        >
                            {shown.map(({ item, isAdded }) => (
                                <li
                                    key={item.feeItemId}
                                    className="flex min-h-12 items-center justify-between gap-3 py-2"
                                >
                                    {isAdded ? (
                                        <AddedFeeItem
                                            item={item}
                                            hint={describeAddableItem(item, nameOf)}
                                            onRemove={() => onRemove(item)}
                                        />
                                    ) : (
                                        <Checkbox
                                            id={`${ADD_MODAL}-${item.feeItemId}`}
                                            checked={ticked.has(item.feeItemId)}
                                            onChange={() => toggle(item.feeItemId)}
                                            label={item.name}
                                            help={describeAddableItem(item, nameOf)}
                                        />
                                    )}
                                </li>
                            ))}
                        </ul>

                        {shown.length === 0 && (
                            <p className="text-muted-foreground mt-3 text-sm">
                                No fee item matches that.
                            </p>
                        )}
                    </>
                )}
            </Modal>
        </>
    );
}
