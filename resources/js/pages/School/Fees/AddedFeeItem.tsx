import { Button } from '@/components/ui';
import type { AddableItem } from './types';

/**
 * A fee item already on the list: a tick where the box would be, so it
 * lines up with the rest and reads as done, and Remove to take it off.
 */
export function AddedFeeItem({
    item,
    hint,
    onRemove,
}: {
    item: AddableItem;
    hint: string;
    onRemove: () => void;
}) {
    return (
        <>
            <span className="flex min-w-0 gap-x-2.5">
                <svg
                    className="text-primary mt-0.5 size-4 shrink-0"
                    xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="3"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    aria-hidden="true"
                >
                    <path d="M20 6 9 17l-5-5" />
                </svg>
                <span className="min-w-0 text-sm">
                    <span className="text-foreground block truncate">{item.name}</span>
                    <span className="text-muted-foreground block truncate text-xs">
                        Added · {hint}
                    </span>
                </span>
            </span>
            <Button
                type="button"
                variant="ghost-destructive"
                size="sm"
                aria-label={`Remove ${item.name}`}
                onClick={onRemove}
            >
                Remove
            </Button>
        </>
    );
}
