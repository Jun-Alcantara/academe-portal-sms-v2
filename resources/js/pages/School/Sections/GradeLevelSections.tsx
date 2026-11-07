import { MasterDetailPane } from '@/components/ui';
import { removeRow, replaceRow } from '../rows';
import type { SectionRowState } from './rows';
import { SectionRow } from './SectionRow';
import type { AdviserOption, GradeLevel } from './types';

/**
 * One grade level's sections in the year on screen, editable: the right-hand
 * half of the Sections screen. Sections are added from above the card.
 */
export function GradeLevelSections({
    level,
    rows,
    advisers,
    onChange,
    errorFor,
}: {
    level: GradeLevel;
    rows: SectionRowState[];
    advisers: AdviserOption[];
    onChange: (rows: SectionRowState[]) => void;
    errorFor: (rowKey: string) => string | undefined;
}) {
    return (
        <MasterDetailPane title={level.name}>
            {rows.length === 0 ? (
                <p className="text-muted-foreground">No sections yet.</p>
            ) : (
                <ul className="space-y-1.5" aria-label={`Sections of ${level.name}`}>
                    {rows.map((row) => (
                        <li key={row.key}>
                            <SectionRow
                                row={row}
                                levelName={level.name}
                                advisers={advisers}
                                error={errorFor(row.key)}
                                onChange={(next) => onChange(replaceRow(rows, next))}
                                onRemove={() => onChange(removeRow(rows, row.key))}
                            />
                        </li>
                    ))}
                </ul>
            )}
        </MasterDetailPane>
    );
}
