import { Checkbox } from '@/components/ui';
import type { CheckableStudent } from './types';

/**
 * Students with a tick box each, and one to tick or untick them all.
 * Used to say who a bulk charge goes to, before it is applied and when
 * late enrollees are added to it.
 */
export function StudentChecklist({
    idPrefix,
    students,
    ticked,
    onChange,
}: {
    /** Keeps the boxes' ids unique when two lists share a page. */
    idPrefix: string;
    students: CheckableStudent[];
    ticked: number[];
    onChange: (ticked: number[]) => void;
}) {
    const tickedSet = new Set(ticked);
    const allTicked = students.length > 0 && students.every((student) => tickedSet.has(student.id));

    const toggle = (id: number, on: boolean) =>
        onChange(on ? [...ticked, id] : ticked.filter((tickedId) => tickedId !== id));

    return (
        <div>
            <div className="border-card-divider border-b pb-3">
                <Checkbox
                    id={`${idPrefix}-all`}
                    label={allTicked ? 'Untick all' : 'Tick all'}
                    checked={allTicked}
                    onChange={(event) =>
                        onChange(event.target.checked ? students.map((student) => student.id) : [])
                    }
                />
            </div>

            <ul className="divide-card-divider scrollbar-slim -me-2 max-h-[min(60vh,34rem)] divide-y overflow-y-auto pe-2">
                {students.map((student) => (
                    <li key={student.id} className="py-2.5">
                        <Checkbox
                            id={`${idPrefix}-${student.id}`}
                            label={student.name}
                            help={placeOf(student)}
                            checked={tickedSet.has(student.id)}
                            onChange={(event) => toggle(student.id, event.target.checked)}
                        />
                    </li>
                ))}
            </ul>
        </div>
    );
}

/** "2026-0001 · Grade 5 · Rizal", leaving out what is not known. */
function placeOf(student: CheckableStudent): string {
    return [student.number, student.gradeLevel, student.section].filter(Boolean).join(' · ');
}
