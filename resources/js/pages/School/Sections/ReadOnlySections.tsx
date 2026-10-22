import { Badge, Card } from '@/components/ui';
import type { LevelWithSections } from './types';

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
                            <li key={section.id} className="py-2 first:pt-0 last:pb-0">
                                {section.name}
                            </li>
                        ))}
                    </ul>
                </Card>
            ))}
        </div>
    );
}
