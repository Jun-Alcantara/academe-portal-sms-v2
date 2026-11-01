import { Checkbox } from '@/components/ui';
import type { Named, SectionChoice } from './types';

/** One grade level's sections, under its name. Nothing when it has none. */
export function SectionGroup({
    gradeLevel,
    sections,
    ticked,
    onToggle,
}: {
    gradeLevel: Named;
    sections: SectionChoice[];
    ticked: number[];
    onToggle: (id: number, on: boolean) => void;
}) {
    if (sections.length === 0) {
        return null;
    }

    return (
        <div className="mt-3 ms-6">
            <p className="text-muted-foreground text-xs font-medium">{gradeLevel.name}</p>
            <TickList
                idPrefix="bulk-section"
                choices={sections}
                ticked={ticked}
                onToggle={onToggle}
            />
        </div>
    );
}

/** Tick boxes in a few columns. */
export function TickList({
    idPrefix,
    choices,
    ticked,
    onToggle,
}: {
    idPrefix: string;
    choices: Named[];
    ticked: number[];
    onToggle: (id: number, on: boolean) => void;
}) {
    return (
        <div className="mt-2 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            {choices.map((choice) => (
                <Checkbox
                    key={choice.id}
                    id={`${idPrefix}-${choice.id}`}
                    label={choice.name}
                    checked={ticked.includes(choice.id)}
                    onChange={(event) => onToggle(choice.id, event.target.checked)}
                />
            ))}
        </div>
    );
}
