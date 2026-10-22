import type { ReactNode } from 'react';
import { Badge, Button, Card } from '@/components/ui';
import { SAVE_FIRST } from './ArchiveWithAttached';
import type { ArchivedGroupProp, ArchivedLevelProp } from './types';

/**
 * What the school has archived, kept apart from what it teaches, each with
 * a way back.
 *
 * Restoring needs no confirm: it takes nothing away, and the row comes back
 * between the neighbours it had. A level whose group is archived waits for
 * the group, and says so.
 */
export function ArchivedGradeLevels({
    groups,
    levels,
    locked,
    onRestore,
}: {
    groups: ArchivedGroupProp[];
    levels: ArchivedLevelProp[];
    /** Set while there are unsaved changes, which restoring would lose. */
    locked: boolean;
    onRestore: (url: string) => void;
}) {
    if (groups.length === 0 && levels.length === 0) {
        return null;
    }

    const restore = (url: string, name: string, refusal: string | null = null) => (
        <Button
            type="button"
            variant="secondary"
            size="sm"
            aria-label={`Restore ${name}`}
            title={locked ? SAVE_FIRST : (refusal ?? undefined)}
            disabled={locked || refusal !== null}
            onClick={() => onRestore(url)}
        >
            Restore
        </Button>
    );

    return (
        <section className="mt-8">
            <Card
                title="Archived"
                description="Not taught any more, and skipped in the order of grades. Their sections, price lists and past years are kept, and each comes back in its old place when restored."
            >
                <ul className="divide-border divide-y">
                    {groups.map((group) => (
                        <Item
                            key={`group-${group.id}`}
                            name={
                                <>
                                    {group.name} <Badge>Group</Badge>
                                </>
                            }
                            detail={
                                group.grade_levels.length > 0
                                    ? `Comes back with ${group.grade_levels.join(', ')}.`
                                    : 'Every grade level in it was archived on its own.'
                            }
                            action={restore(group.restore_url, group.name)}
                        />
                    ))}

                    {levels.map((level) => (
                        <Item
                            key={`level-${level.id}`}
                            name={level.name}
                            detail={level.restore_refusal ?? `In ${level.group_name}.`}
                            action={restore(level.restore_url, level.name, level.restore_refusal)}
                        />
                    ))}
                </ul>
            </Card>
        </section>
    );
}

function Item({ name, detail, action }: { name: ReactNode; detail: string; action: ReactNode }) {
    return (
        <li className="flex items-center justify-between gap-4 py-2.5 first:pt-0 last:pb-0">
            <div className="min-w-0">
                <p className="text-foreground text-sm font-medium">{name}</p>
                <p className="text-muted-foreground mt-0.5 text-xs">{detail}</p>
            </div>
            <span className="shrink-0">{action}</span>
        </li>
    );
}
