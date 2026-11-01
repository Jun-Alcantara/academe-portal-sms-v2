import { Radio } from '@/components/ui';
import { SectionGroup, TickList } from './TargetTicks';
import type { Named, SectionChoice, TargetType } from './types';

const targets: { value: TargetType; label: string; help: string }[] = [
    { value: 'school', label: 'Whole school', help: 'Every enrolled student this school year.' },
    {
        value: 'grade_levels',
        label: 'Grade levels',
        help: 'Everyone in the grade levels you tick.',
    },
    { value: 'sections', label: 'Sections', help: 'Everyone in the sections you tick.' },
];

/**
 * Who a bulk charge reaches: the whole school, or the grade levels or
 * sections ticked under it. Switching between them starts the ticks over,
 * since a grade level's id means nothing as a section.
 */
export function TargetPicker({
    targetType,
    targetIds,
    gradeLevels,
    sections,
    error,
    onChange,
}: {
    targetType: TargetType;
    targetIds: number[];
    gradeLevels: Named[];
    /** The chosen school year's sections only. */
    sections: SectionChoice[];
    error?: string;
    onChange: (targetType: TargetType, targetIds: number[]) => void;
}) {
    const toggle = (id: number, on: boolean) =>
        onChange(
            targetType,
            on ? [...targetIds, id] : targetIds.filter((tickedId) => tickedId !== id),
        );

    return (
        <fieldset>
            <legend className="text-foreground mb-2 text-sm font-medium">
                Charge to
                <span className="text-destructive ms-0.5" aria-hidden="true">
                    *
                </span>
            </legend>

            <div className="space-y-2.5">
                {targets.map((target) => (
                    <Radio
                        key={target.value}
                        id={`bulk-target-${target.value}`}
                        name="bulk-target"
                        label={target.label}
                        help={target.help}
                        checked={targetType === target.value}
                        onChange={() => onChange(target.value, [])}
                    />
                ))}
            </div>

            {targetType === 'grade_levels' && (
                <div className="ms-6">
                    <TickList
                        idPrefix="bulk-grade"
                        choices={gradeLevels}
                        ticked={targetIds}
                        onToggle={toggle}
                    />
                </div>
            )}

            {targetType === 'sections' &&
                (sections.length === 0 ? (
                    <p className="text-muted-foreground mt-3 ms-6 text-sm">
                        This school year has no sections yet.
                    </p>
                ) : (
                    gradeLevels.map((gradeLevel) => (
                        <SectionGroup
                            key={gradeLevel.id}
                            gradeLevel={gradeLevel}
                            sections={sections.filter(
                                (section) => section.gradeLevelId === gradeLevel.id,
                            )}
                            ticked={targetIds}
                            onToggle={toggle}
                        />
                    ))
                ))}

            {error && <p className="text-destructive mt-2 text-xs">{error}</p>}
        </fieldset>
    );
}
