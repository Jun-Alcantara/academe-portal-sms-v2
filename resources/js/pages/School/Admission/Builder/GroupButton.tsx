import type { PictureGroup } from './types';

/** One group in the builder's list, with how many of its questions are asked. */
export function GroupButton({
    group,
    open,
    hasError,
    onOpen,
}: {
    group: PictureGroup;
    open: boolean;
    hasError: boolean;
    onOpen: () => void;
}) {
    const asked = group.fields.filter((field) => field.enabled || field.system).length;

    return (
        <button
            type="button"
            onClick={onOpen}
            aria-current={open ? 'true' : undefined}
            className="focus-visible:ring-ring -my-1 -me-1.5 block w-[calc(100%+0.375rem)] rounded py-2 pe-1.5 text-start focus-visible:ring-2 focus-visible:outline-none"
        >
            <span className="text-foreground block truncate text-sm">
                {group.label || 'New group'}
                {hasError && <span className="text-destructive ms-1">•</span>}
            </span>
            <span className="text-muted-foreground block text-xs">
                {asked} of {group.fields.length} asked
            </span>
        </button>
    );
}
