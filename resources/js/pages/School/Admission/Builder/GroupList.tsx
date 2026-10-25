import { Button, MasterDetailPane, ReorderableList } from '@/components/ui';
import { GroupButton } from './GroupButton';
import { LOCKED_GROUP, type PictureGroup } from './types';

/**
 * Every group of the form, in the order parents see them. Drag to move one;
 * a group the school adds goes at the end. "Applying for" is pinned first
 * and cannot be dragged.
 */
export function GroupList({
    groups,
    openKey,
    errors,
    onOpen,
    onReorder,
    onAdd,
}: {
    groups: PictureGroup[];
    openKey: string;
    errors: Record<string, string>;
    onOpen: (key: string) => void;
    onReorder: (groups: PictureGroup[]) => void;
    onAdd: () => void;
}) {
    const locked = groups.find((group) => group.key === LOCKED_GROUP);
    const movable = groups.filter((group) => group.key !== LOCKED_GROUP);
    const errorIn = (group: PictureGroup) => {
        const index = groups.indexOf(group);

        return Object.keys(errors).some((key) => key.startsWith(`groups.${index}.`));
    };

    return (
        <MasterDetailPane title="Groups">
            {locked && (
                <div
                    className={`mb-0.5 flex items-center gap-1.5 rounded-lg px-1.5 py-1 transition-colors ${
                        locked.key === openKey
                            ? 'bg-primary/20 font-semibold'
                            : 'hover:bg-muted-hover'
                    }`}
                >
                    <LockGlyph />
                    <GroupButton
                        group={locked}
                        open={locked.key === openKey}
                        hasError={errorIn(locked)}
                        onOpen={() => onOpen(locked.key)}
                    />
                </div>
            )}

            <ReorderableList
                items={movable}
                itemKey={(group) => group.key}
                onReorder={(moved) => onReorder(locked ? [locked, ...moved] : moved)}
                label="Groups of the admission form"
                isSelected={(group) => group.key === openKey}
                tone="flat"
            >
                {(group) => (
                    <GroupButton
                        group={group}
                        open={group.key === openKey}
                        hasError={errorIn(group)}
                        onOpen={() => onOpen(group.key)}
                    />
                )}
            </ReorderableList>

            <div className="mt-1.5">
                <Button type="button" variant="ghost-primary" size="sm" onClick={onAdd}>
                    Add a group
                </Button>
            </div>
        </MasterDetailPane>
    );
}

/** Where a drag handle would be, for the one group that cannot move. */
function LockGlyph() {
    return (
        <span className="text-muted-foreground inline-flex size-6 shrink-0 items-center justify-center">
            <svg
                viewBox="0 0 20 20"
                fill="none"
                stroke="currentColor"
                strokeWidth="1.5"
                strokeLinecap="round"
                strokeLinejoin="round"
                className="size-3.5"
                role="img"
                aria-label="Locked"
            >
                <rect x="4.5" y="9" width="11" height="8" rx="1.5" />
                <path d="M7 9V6.5a3 3 0 0 1 6 0V9" />
            </svg>
        </span>
    );
}
