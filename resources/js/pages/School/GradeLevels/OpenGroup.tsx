import { Button } from '@/components/ui';
import { TrashIcon } from '../icons';
import { replaceRow } from '../rows';
import { ArchiveConfirm, ArchiveTrigger } from './ArchiveWithAttached';
import { GradeLevelRows } from './GradeLevelRows';
import {
    canRemoveGroup,
    errorsForGroup,
    groupArchiveId,
    levelArchiveId,
    moveLevel,
    type GroupRow,
} from './levelRows';
import { GroupDetail } from './GroupDetail';
import { GroupTerms } from './GroupTerms';
import { TermsChangeAlert } from './TermsChangeAlert';
import type { TermSetOption } from './types';
import type { useGradeLevelEditor } from './useGradeLevelEditor';

/**
 * The open group, everything inside it, and the confirms for archiving it
 * or one of its saved levels.
 *
 * The confirms sit beside the pane rather than in the level rows, because
 * those rows can be dragged and a dialog inside one would go with it.
 */
export function OpenGroup({
    editor,
    group,
    termSets,
    years,
}: {
    editor: ReturnType<typeof useGradeLevelEditor>;
    group: GroupRow;
    termSets: TermSetOption[];
    years: { running: string | null; upcoming: string | null };
}) {
    const { rows, setRows, selection, errors, processing, dirty, act } = editor;
    const groupErrors = errorsForGroup(errors, rows.indexOf(group));
    const locked = dirty || processing;
    const name = group.name.trim() === '' ? 'this group' : group.name;
    const groupArchive = group.archive;

    const action =
        group.id === null ? (
            canRemoveGroup(group) && (
                <Button
                    type="button"
                    variant="ghost-destructive"
                    size="sm"
                    onClick={() => selection.remove(group.key)}
                >
                    <TrashIcon />
                    Remove this group
                </Button>
            )
        ) : (
            <ArchiveTrigger
                target={groupArchiveId(group.id)}
                label={`Archive ${name}`}
                disabled={locked}
            >
                Archive this group
            </ArchiveTrigger>
        );

    return (
        <>
            <GroupDetail
                row={group}
                notice={
                    <TermsChangeAlert row={group} termSets={termSets} running={years.running} />
                }
                terms={
                    <GroupTerms
                        row={group}
                        termSets={termSets}
                        error={groupErrors.term_set_id}
                        years={years}
                        onChange={(next) => setRows(replaceRow(rows, next))}
                    />
                }
                errors={groupErrors}
                autoFocusName={group.key === selection.focusKey}
                onChange={(next) => setRows(replaceRow(rows, next))}
                action={action}
            >
                <GradeLevelRows
                    group={group}
                    groups={rows}
                    termSets={termSets}
                    errors={groupErrors}
                    archiveLocked={locked}
                    onChange={(gradeLevels) => setRows(replaceRow(rows, { ...group, gradeLevels }))}
                    onMove={(levelKey, targetKey) => {
                        setRows(moveLevel(rows, levelKey, targetKey));
                        // Follow the level, so its terms warning is on screen.
                        selection.select(targetKey);
                    }}
                />
            </GroupDetail>

            {group.id !== null && groupArchive && (
                <ArchiveConfirm
                    id={groupArchiveId(group.id)}
                    name={name}
                    archive={groupArchive}
                    onConfirm={() => act(groupArchive.url)}
                >
                    <p>
                        Its grade levels go with it:{' '}
                        {group.gradeLevels.map((level) => level.name).join(', ')}.
                    </p>
                    {group.upcomingKeepsTerms && years.upcoming && (
                        <p>
                            {years.upcoming} still asks for its term dates, for what is attached
                            there.
                        </p>
                    )}
                </ArchiveConfirm>
            )}

            {group.gradeLevels.map(({ key, id, name: levelName, archive }) =>
                id !== null && archive ? (
                    <ArchiveConfirm
                        key={key}
                        id={levelArchiveId(id)}
                        name={levelName}
                        archive={archive}
                        onConfirm={() => act(archive.url)}
                    />
                ) : null,
            )}
        </>
    );
}
