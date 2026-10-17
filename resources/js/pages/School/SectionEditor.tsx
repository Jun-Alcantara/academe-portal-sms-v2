import { Card } from '@/components/ui';
import { NameRows } from './Setup/NameRows';
import { newRow, toRows, type Row } from './Setup/rows';

export interface GradeLevel {
    id: number;
    name: string;
}

export interface SectionInput {
    id: number;
    grade_level_id: number;
    name: string;
}

/** Sections being edited, kept per grade level so the screen can group them. */
export type SectionsByLevel = Record<number, Row[]>;

/**
 * Sections grouped under each grade level.
 *
 * Shared by the setup step and the sections screen that comes after it,
 * because they are the same job: a school that skipped the step has to be
 * able to do it later, and the two would otherwise drift.
 *
 * No adviser is asked for anywhere here. No teacher has an account until
 * staff invites exist, so there is nobody to pick.
 */
export function SectionEditor({
    gradeLevels,
    sections,
    onChange,
    errors,
}: {
    gradeLevels: GradeLevel[];
    sections: SectionsByLevel;
    onChange: (sections: SectionsByLevel) => void;
    errors: Record<string, string>;
}) {
    return (
        <div className="space-y-3">
            {gradeLevels.map((level) => (
                <Card key={level.id} title={level.name}>
                    <NameRows
                        rows={sections[level.id] ?? []}
                        onChange={(rows) => onChange({ ...sections, [level.id]: rows })}
                        label={`Sections of ${level.name}`}
                        placeholder="Rizal"
                        addLabel="Add a section"
                        error={errors[`gradeLevel.${level.id}`]}
                    />
                </Card>
            ))}
        </div>
    );
}

/** The rows the server sent, grouped the way the screen shows them. */
export function groupByLevel(
    gradeLevels: GradeLevel[],
    sections: SectionInput[],
): SectionsByLevel {
    return Object.fromEntries(
        gradeLevels.map((level) => [
            level.id,
            toRows(sections.filter((section) => section.grade_level_id === level.id)),
        ]),
    );
}

/** Back into the flat list the server takes, dropping rows left blank. */
export function toSectionsPayload(sections: SectionsByLevel) {
    return Object.entries(sections).flatMap(([gradeLevelId, rows]) =>
        rows
            .filter((row) => row.name.trim() !== '')
            .map((row) => ({
                id: row.id,
                grade_level_id: Number(gradeLevelId),
                name: row.name.trim(),
            })),
    );
}

/** An empty row, for the "add" buttons above. */
export { newRow };
