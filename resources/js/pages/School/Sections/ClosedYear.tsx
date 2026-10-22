import { Alert } from '@/components/ui';
import { ReadOnlySections } from './ReadOnlySections';
import type { GradeLevel, LevelWithSections, SectionInput } from './types';

/** A closed year's sections under the levels in use, or a plain line when it had none. */
export function ClosedYear({
    name,
    gradeLevels,
    sections,
}: {
    name: string;
    gradeLevels: GradeLevel[];
    sections: SectionInput[];
}) {
    const levels = byLevel(gradeLevels, sections);

    return (
        <>
            <Alert tone="info" title={`${name} is closed`}>
                Its sections are kept as a record of that year and cannot be changed.
            </Alert>

            {levels.length === 0 ? (
                <p className="text-muted-foreground text-sm">
                    No sections were set up under the grade levels in use in {name}.
                </p>
            ) : (
                <ReadOnlySections levels={levels} />
            )}
        </>
    );
}

/** Each level that has sections in the year, with them, in grade order. */
function byLevel(gradeLevels: GradeLevel[], sections: SectionInput[]): LevelWithSections[] {
    return gradeLevels
        .map((level) => ({
            ...level,
            sections: sections.filter((section) => section.grade_level_id === level.id),
        }))
        .filter((level) => level.sections.length > 0);
}
