import { Button, Card } from '@/components/ui';
import { PlusIcon } from '../icons';
import { newRow, removeRow, replaceRow, type Row } from '../rows';
import { SectionRow } from './SectionRow';
import type { GradeLevel } from './types';

/** One grade level's sections in the year on screen, editable. */
export function GradeLevelSections({
    level,
    rows,
    onChange,
    errorFor,
}: {
    level: GradeLevel;
    rows: Row[];
    onChange: (rows: Row[]) => void;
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
                                error={errorFor(row.key)}
                                onChange={(name) => onChange(replaceRow(rows, { ...row, name }))}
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
                    onClick={() => onChange([...rows, newRow()])}
                >
                    <PlusIcon />
                    Add a section
                </Button>
            </div>
        </Card>
    );
}
