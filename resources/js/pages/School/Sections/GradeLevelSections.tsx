import { Button, MasterDetailPane } from '@/components/ui';
import { PlusIcon } from '../icons';
import { removeRow, replaceRow } from '../rows';
import { newSectionRow, type SectionRowState } from './rows';
import { SECTION_COLUMNS, SectionRow } from './SectionRow';
import type { AdviserOption, GradeLevel } from './types';

/**
 * The right-hand half of the Sections screen: the open grade level's
 * sections in the year on screen, editable.
 *
 * The column names sit once above the rows rather than on every box. On a
 * phone the boxes stack, the names would point at nothing, so they go.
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
                <>
                    <div
                        className={`text-muted-foreground mb-1.5 hidden text-xs font-medium sm:grid ${SECTION_COLUMNS}`}
                        aria-hidden="true"
                    >
                        <span>Section</span>
                        <span>Adviser</span>
                        <span>Seats</span>
                    </div>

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
                </>
            )}

            <div className="mt-1.5">
                <Button
                    type="button"
                    variant="ghost-primary"
                    size="sm"
                    onClick={() => onChange([...rows, newSectionRow()])}
                >
                    <PlusIcon />
                    Add a section
                </Button>
            </div>
        </MasterDetailPane>
    );
}
