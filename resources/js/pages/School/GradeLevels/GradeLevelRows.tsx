import { Alert, Button, ReorderableList } from '@/components/ui';
import { PlusIcon, TrashIcon } from '../icons';
import { removeRow, replaceRow } from '../rows';
import type { TermSetOption } from './types';
import { ArchiveTrigger } from './ArchiveWithAttached';
import { GradeLevelRow } from './GradeLevelRow';
import {
    groupWithOtherTerms,
    levelArchiveId,
    newLevelRow,
    numberLevels,
    type GroupRow,
    type LevelRow,
} from './gradeLevelRows';

/**
 * The levels of the open group, in the order students move through them.
 *
 * Reordering happens inside the group only. A level changes group through
 * its Move to picker, which never offers a group that is not on the page.
 * Moving a level opens the group it went to, where a change of terms is
 * warned about on its row.
 * A saved level is never removed here, only archived; its confirm is drawn
 * outside the list, by whoever renders this.
 */
export function GradeLevelRows({
    group,
    groups,
    termSets,
    errors,
    archiveLocked,
    onChange,
    onMove,
}: {
    group: GroupRow;
    /** Every group on the page, which is what Move to chooses from. */
    groups: GroupRow[];
    termSets: TermSetOption[];
    /** Only this group's own errors, as `errorsForGroup` returns them. */
    errors: Record<string, string>;
    /** Set while there are unsaved changes, which archiving would lose. */
    archiveLocked: boolean;
    onChange: (levels: LevelRow[]) => void;
    onMove: (levelKey: string, targetKey: string) => void;
}) {
    const numbers = numberLevels(groups);

    const actionFor = (level: LevelRow) => {
        const name = level.name.trim() === '' ? 'this grade level' : level.name;

        return level.id === null ? (
            <Button
                type="button"
                variant="ghost-destructive"
                size="sm"
                iconOnly
                aria-label={`Remove ${name}`}
                onClick={() => onChange(removeRow(group.gradeLevels, level.key))}
            >
                <TrashIcon />
            </Button>
        ) : (
            <ArchiveTrigger
                target={levelArchiveId(level.id)}
                label={`Archive ${name}`}
                disabled={archiveLocked}
            >
                Archive
            </ArchiveTrigger>
        );
    };

    const termsName = (row: GroupRow) =>
        termSets.find((termSet) => String(termSet.id) === row.termSetId)?.name ?? 'no terms yet';

    // A group cannot be left empty, so its only level has nowhere to go.
    const moveOptions = groups
        .filter((other) => other.key !== group.key && group.gradeLevels.length > 1)
        .map((other) => ({
            value: other.key,
            label: other.name.trim() === '' ? 'New group' : other.name,
        }));

    const statusFor = (level: LevelRow, index: number) => {
        const error = errors[`grade_levels.${index}.name`];
        const home = groupWithOtherTerms(level, group, groups);

        if (error) {
            return <p className="text-destructive text-xs">{error}</p>;
        }

        return home ? (
            <Alert tone="warning" title="The terms are different here">
                {home.name.trim() === '' ? 'Its old group' : home.name} follows {termsName(home)}.{' '}
                {group.name.trim() === '' ? 'This group' : group.name} follows {termsName(group)},
                so this grade level follows {termsName(group)} from now on.
            </Alert>
        ) : null;
    };

    return (
        <div>
            <p className="text-foreground text-sm font-medium">Grade levels</p>
            <p className="text-muted-foreground mt-1.5 mb-2 text-xs">
                Lowest at the top. Drag them, or use the arrow keys on a row&rsquo;s grip. To put
                one in another group, use Move to (a group keeps at least one level).
            </p>

            <ReorderableList
                items={group.gradeLevels}
                itemKey={(level) => level.key}
                onReorder={onChange}
                label="Grade levels"
                tone="flat"
            >
                {(level, index) => (
                    <GradeLevelRow
                        level={level}
                        number={numbers[level.key]}
                        moveOptions={moveOptions}
                        status={statusFor(level, index)}
                        onChange={(next) => onChange(replaceRow(group.gradeLevels, next))}
                        onMove={(targetKey) => onMove(level.key, targetKey)}
                        action={actionFor(level)}
                    />
                )}
            </ReorderableList>

            {errors.grade_levels && (
                <p className="text-destructive mt-2 text-xs">{errors.grade_levels}</p>
            )}

            <div className="mt-1.5">
                <Button
                    type="button"
                    variant="ghost-primary"
                    size="sm"
                    onClick={() => onChange([...group.gradeLevels, newLevelRow()])}
                >
                    <PlusIcon />
                    Add a grade level
                </Button>
            </div>
        </div>
    );
}
