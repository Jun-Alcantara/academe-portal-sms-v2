import { useState } from 'react';
import { Button, Input } from '@/components/ui';
import { TrashIcon } from '../icons';
import { newRow, removeRow, replaceRow, type Row } from '../rows';
import type { GradeLevel, SectionsByLevel } from '../SectionEditor';

const MOST = 20;

/**
 * The Sections step as one line per grade level: how many sections it has,
 * and their names side by side.
 *
 * Thirteen grade levels as thirteen tall boxes is a long scroll for what is
 * mostly "three sections each". Typing a number fills in Section A, B, C,
 * which can then be renamed. The Sections screen after setup keeps the
 * fuller editor.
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
            {gradeLevels.map((level) => {
                const rows = sections[level.id] ?? [];
                const set = (next: Row[]) => onChange({ ...sections, [level.id]: next });
                const error = errors[`gradeLevel.${level.id}`];

                return (
                    <li key={level.id} className="grid gap-3 px-5 py-3 sm:grid-cols-[8rem_7.5rem_1fr] sm:items-start">
                        <p className="text-foreground text-sm font-semibold sm:pt-2">{level.name}</p>

                        <CountInput
                            count={rows.length}
                            label={`How many sections in ${level.name}`}
                            onCount={(count) => set(resize(rows, count))}
                        />

                        <div>
                            <div className="flex flex-wrap gap-2">
                                {rows.map((row) => (
                                    <SectionName
                                        key={row.key}
                                        row={row}
                                        level={level.name}
                                        onRename={(name) => set(replaceRow(rows, { ...row, name }))}
                                        onRemove={() => set(removeRow(rows, row.key))}
                                    />
                                ))}
                            </div>
                            {rows.length === 0 && (
                                <p className="text-muted-foreground text-xs sm:pt-2.5">Type how many, or leave it for later.</p>
                            )}
                            {error && <p className="text-destructive mt-1 text-xs">{error}</p>}
                        </div>
                    </li>
                );
            })}
        </ul>
    );
}

/**
 * The "How many?" box. It keeps what is typed, so clearing it to type a new
 * number does not wipe the sections on the way; only a number changes them.
 */
function CountInput({ count, label, onCount }: { count: number; label: string; onCount: (count: number) => void }) {
    const [typed, setTyped] = useState(count === 0 ? '' : String(count));
    const shown = typed === '' || Number(typed) === count ? typed : String(count);

    return (
        <Input
            type="number"
            min={0}
            max={MOST}
            aria-label={label}
            placeholder="How many?"
            value={shown}
            onChange={(event) => {
                setTyped(event.target.value);

                if (event.target.value !== '') {
                    onCount(Number(event.target.value));
                }
            }}
        />
    );
}

function SectionName({
    row,
    level,
    onRename,
    onRemove,
}: {
    row: Row;
    level: string;
    onRename: (name: string) => void;
    onRemove: () => void;
}) {
    return (
        <span className="flex w-40 items-center gap-0.5">
            <Input
                value={row.name}
                aria-label={`${level} section name`}
                onChange={(event) => onRename(event.target.value)}
            />
            <span className="shrink-0">
                <Button
                    type="button"
                    variant="ghost-destructive"
                    size="sm"
                    iconOnly
                    aria-label={`Remove ${row.name.trim() === '' ? 'this section' : row.name}`}
                    onClick={onRemove}
                >
                    <TrashIcon />
                </Button>
            </span>
        </span>
    );
}

/**
 * The list grown or shrunk to a count. New ones are named Section A, B, C,
 * skipping letters already taken; shrinking drops from the end.
 */
function resize(rows: Row[], wanted: number): Row[] {
    const count = Number.isNaN(wanted) ? 0 : Math.min(Math.max(Math.floor(wanted), 0), MOST);

    if (count <= rows.length) {
        return rows.slice(0, count);
    }

    const taken = new Set(rows.map((row) => row.name.trim()));
    const names = Array.from({ length: 26 }, (_, index) => `Section ${String.fromCharCode(65 + index)}`).filter(
        (name) => !taken.has(name),
    );

    return [...rows, ...names.slice(0, count - rows.length).map((name) => newRow(name))];
}
