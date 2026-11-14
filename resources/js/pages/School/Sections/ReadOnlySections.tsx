import { Badge, Card } from '@/components/ui';
import type { Adviser, LevelWithSections } from './types';

/** Who advised a section, or that nobody did. */
function adviserLine(adviser: Adviser | null): string {
    if (adviser === null) {
        return 'No adviser';
    }

    return adviser.deactivated ? `${adviser.name} (deactivated)` : adviser.name;
}

/** How many seats a section had, or nothing when it had no limit. */
function seatsLine(seats: number | null): string {
    if (seats === null) {
        return '';
    }

    return seats === 1 ? ' · 1 seat' : ` · ${seats} seats`;
}

/**
 * Sections shown and never edited: a closed year's, and in any year those
 * under an archived grade level. Each grade level is a card of its own, in
 * grade order, so it reads like the editor it stands in for.
 */
export function ReadOnlySections({
    levels,
    archived = false,
}: {
    levels: LevelWithSections[];
    /** Marks every level as archived. */
    archived?: boolean;
}) {
    return (
        <div className="space-y-3">
            {levels.map((level) => (
                <Card
                    key={level.id}
                    title={level.name}
                    actions={archived ? <Badge>Archived</Badge> : undefined}
                >
                    <ul className="divide-border divide-y" aria-label={`Sections of ${level.name}`}>
                        {level.sections.map((section) => (
                            <li
                                key={section.id}
                                className="flex flex-wrap items-baseline justify-between gap-x-4 py-2 first:pt-0 last:pb-0"
                            >
                                <span>{section.name}</span>
                                <span className="text-muted-foreground text-sm">
                                    {adviserLine(section.adviser)}
                                    {seatsLine(section.seats)}
                                </span>
                            </li>
                        ))}
                    </ul>
                </Card>
            ))}
        </div>
    );
}
