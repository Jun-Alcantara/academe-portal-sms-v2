import { Button, MasterDetailPane, ReorderableList } from '@/components/ui';
import { GroupButton } from './GroupButton';
import type { PictureGroup } from './types';

/**
 * Every group of the form, in the order parents see them. Drag to move one;
 * a group the school adds goes at the end.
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
    return (
        <MasterDetailPane title="Groups">
            <ReorderableList
                items={groups}
                itemKey={(group) => group.key}
                onReorder={onReorder}
                label="Groups of the admission form"
                isSelected={(group) => group.key === openKey}
                tone="flat"
            >
                {(group, index) => (
                    <GroupButton
                        group={group}
                        open={group.key === openKey}
                        hasError={Object.keys(errors).some((key) =>
                            key.startsWith(`groups.${index}.`),
                        )}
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
