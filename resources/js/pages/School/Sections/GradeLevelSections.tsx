import { Button, Card } from '@/components/ui';
import { PlusIcon } from '../icons';
import { removeRow, replaceRow } from '../rows';
import { newSectionRow, type SectionRowState } from './rows';
import { SectionRow } from './SectionRow';
import type { AdviserOption, GradeLevel } from './types';

/** One grade level's sections in the year on screen, editable. */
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
        <Card title={level.name}>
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
        </Card>
    );
}
