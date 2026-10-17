import { useState, type ReactNode } from 'react';

interface ReorderableListProps<T> {
    items: T[];
    /** Stable key per row. Index will not do — rows move. */
    itemKey: (item: T) => string;
    /** Called with the whole list in its new order. */
    onReorder: (items: T[]) => void;
    /** What the list is, for anyone not looking at the screen. */
    label: string;
    /**
     * Marks the row being worked on, when this list is the left half of a
     * MasterDetail. Left out, no row is ever drawn as current.
     */
    isSelected?: (item: T) => boolean;
    children: (item: T, index: number) => ReactNode;
}

/**
 * A list whose rows can be put in a different order.
 *
 * Dragging is the obvious way and the arrow keys are the other one: a list
 * that can only be dragged is a list some people cannot use at all, and one
 * nobody can test without a browser. Both end in the same callback.
 *
 * Order is held by the caller, not here. These rows usually are the thing
 * being saved, so a second copy of the order inside this component is a
 * second thing to keep right.
 */
export function ReorderableList<T>({
    items,
    itemKey,
    onReorder,
    label,
    isSelected,
    children,
}: ReorderableListProps<T>) {
    const [draggingKey, setDraggingKey] = useState<string | null>(null);

    const move = (from: number, to: number) => {
        if (to < 0 || to >= items.length || from === to) {
            return;
        }

        const next = [...items];
        const [moved] = next.splice(from, 1);
        next.splice(to, 0, moved);
        onReorder(next);
    };

    return (
        <ul className="space-y-2" aria-label={label}>
            {items.map((item, index) => {
                const key = itemKey(item);

                return (
                    <li
                        key={key}
                        draggable
                        onDragStart={() => setDraggingKey(key)}
                        onDragEnd={() => setDraggingKey(null)}
                        onDragOver={(event) => event.preventDefault()}
                        onDrop={(event) => {
                            event.preventDefault();
                            const from = items.findIndex(
                                (other) => itemKey(other) === draggingKey,
                            );
                            if (from !== -1) {
                                move(from, index);
                            }
                            setDraggingKey(null);
                        }}
                        className={[
                            'flex items-start gap-2 rounded-xl p-2 ring-1 transition-colors',
                            isSelected?.(item)
                                ? 'bg-muted ring-primary'
                                : 'bg-card ring-card-line',
                            draggingKey === key ? 'opacity-40' : '',
                        ].join(' ')}
                    >
                        <ReorderHandle
                            position={index + 1}
                            total={items.length}
                            label={label}
                            onMove={(direction) =>
                                move(index, index + direction)
                            }
                        />
                        <div className="min-w-0 grow">
                            {children(item, index)}
                        </div>
                    </li>
                );
            })}
        </ul>
    );
}

/**
 * The grip. Focusable on purpose: the arrow keys are what makes this list
 * reorderable without a mouse, and they need somewhere to land.
 */
function ReorderHandle({
    position,
    total,
    label,
    onMove,
}: {
    position: number;
    total: number;
    label: string;
    onMove: (direction: -1 | 1) => void;
}) {
    return (
        <button
            type="button"
            aria-label={`${label}, item ${position} of ${total}. Use the up and down arrow keys to move it.`}
            onKeyDown={(event) => {
                if (event.key !== 'ArrowUp' && event.key !== 'ArrowDown') {
                    return;
                }

                // The page would otherwise scroll out from under the row
                // being moved.
                event.preventDefault();
                onMove(event.key === 'ArrowUp' ? -1 : 1);
            }}
            className="text-muted-foreground hover:bg-muted-hover hover:text-foreground focus-visible:ring-ring mt-0.5 cursor-grab rounded-lg p-1.5 focus-visible:ring-2 focus-visible:outline-none"
        >
            <svg
                viewBox="0 0 20 20"
                fill="currentColor"
                className="size-4"
                aria-hidden="true"
            >
                <path d="M7 4a1.25 1.25 0 1 1 0 2.5A1.25 1.25 0 0 1 7 4Zm6 0a1.25 1.25 0 1 1 0 2.5A1.25 1.25 0 0 1 13 4ZM7 8.75a1.25 1.25 0 1 1 0 2.5 1.25 1.25 0 0 1 0-2.5Zm6 0a1.25 1.25 0 1 1 0 2.5 1.25 1.25 0 0 1 0-2.5ZM7 13.5a1.25 1.25 0 1 1 0 2.5 1.25 1.25 0 0 1 0-2.5Zm6 0a1.25 1.25 0 1 1 0 2.5 1.25 1.25 0 0 1 0-2.5Z" />
            </svg>
        </button>
    );
}
