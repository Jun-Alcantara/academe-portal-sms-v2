import { useState } from 'react';
import { TagsInput } from '@/components/ui';
import { newRow, type Row } from '../rows';
import type { GradeLevel, SectionsByLevel } from '../SectionEditor';

/**
 * The Sections step as one line per grade level, with one box that takes
 * every section name as a chip: Rosal, Sampaguita.
 *
 * A count box plus a box per name cost three moves a section (click, select
 * all, type), which wore out the admin long before Grade 6. Typing the names
 * in one go is one move per grade level, and the count follows from them.
 * The Sections screen after setup keeps the fuller editor.
 */
export function QuickSections({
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
        <ul className="bg-card ring-card-line divide-card-divider divide-y overflow-hidden rounded-2xl shadow-xs ring-1">
            {gradeLevels.map((level) => (
                <li key={level.id} className="grid gap-2 px-5 py-3 sm:grid-cols-[8rem_1fr] sm:items-start sm:gap-3">
                    <p className="text-foreground text-sm font-semibold sm:pt-2">{level.name}</p>
                    <NamesInput
                        level={level.name}
                        rows={sections[level.id] ?? []}
                        onChange={(rows) => onChange({ ...sections, [level.id]: rows })}
                        error={errors[`gradeLevel.${level.id}`]}
                    />
                </li>
            ))}
        </ul>
    );
}

/**
 * One grade level's names, as chips. The rows are matched against what the
 * page opened with, so a saved section keeps its place.
 */
function NamesInput({
    level,
    rows,
    onChange,
    error,
}: {
    level: string;
    rows: Row[];
    onChange: (rows: Row[]) => void;
    error?: string;
}) {
    const [opened] = useState(rows);
    const count = rows.length;

    return (
        <div>
            <TagsInput
                defaultValues={opened.map((row) => row.name)}
                aria-label={`${level} section names`}
                placeholder="Type a name, then Enter"
                hasError={error !== undefined}
                onChange={(names) => onChange(matchRows(opened, names))}
            />
            <p className="text-muted-foreground mt-1 text-xs">
                {count === 0 ? 'Press Enter or a comma after each name, or leave it for later.' : `${count} ${count === 1 ? 'section' : 'sections'}`}
            </p>
            {error && <p className="text-destructive mt-1 text-xs">{error}</p>}
        </div>
    );
}

/**
 * The typed names as rows, keeping the sections the page opened with where
 * it can: a name still there keeps its section, and a name typed over one in
 * the same place is a rename. Anything else is new, and goes last.
 *
 * Matching against what the page opened with, not the last keystroke, is
 * what lets a half-typed rename find its way back to the saved section.
 * Sections have no order of their own and list oldest first, so handing a
 * new name to an old section further along would jump it up the list.
 */
function matchRows(opened: Row[], names: string[]): Row[] {
    const sameName = (row: Row, name: string) => row.name.trim().toLowerCase() === name.toLowerCase();
    const used = new Set<string>();
    const take = (row: Row | undefined, name: string) => {
        if (row === undefined || used.has(row.key)) {
            return null;
        }

        used.add(row.key);

        return { ...row, name };
    };

    const kept = names.map((name) => take(opened.find((row) => sameName(row, name)), name));

    return kept.map((row, index) => {
        const inPlace = opened[index];
        const renamed = inPlace && !names.some((name) => sameName(inPlace, name)) ? take(inPlace, names[index]) : null;

        return row ?? renamed ?? newRow(names[index]);
    });
}
