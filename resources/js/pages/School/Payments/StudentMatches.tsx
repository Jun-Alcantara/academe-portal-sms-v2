import { Link } from '@inertiajs/react';
import { formatPeso } from '@/components/ui';

export interface FoundStudent {
    id: number;
    name: string;
    number: string | null;
    /** Everything still owed, every school year, in centavos. */
    owed: number;
    url: string;
}

/**
 * The students matching the search, floating under the search box the way
 * a dropdown's list does, over whatever is below. Each says what they owe,
 * so the right one is easy to pick out.
 */
export function StudentMatches({ students, search }: { students: FoundStudent[]; search: string }) {
    return (
        <div className="bg-dropdown ring-dropdown-line absolute z-30 mt-1 w-full rounded-lg shadow-lg ring-1">
            {students.length === 0 ? (
                <p className="text-muted-foreground px-3 py-6 text-center text-sm">
                    No student matches &ldquo;{search}&rdquo;.
                </p>
            ) : (
                <ul className="scrollbar-slim max-h-80 overflow-y-auto p-1">
                    {students.map((student) => (
                        <li key={student.id}>
                            <Link
                                href={student.url}
                                className="hover:bg-muted-hover flex items-center justify-between gap-4 rounded-md px-3 py-2.5"
                            >
                                <span className="min-w-0">
                                    <span className="text-foreground block text-sm font-medium">
                                        {student.name}
                                    </span>
                                    <span className="text-muted-foreground block text-xs tabular-nums">
                                        {student.number ?? 'No student number yet'}
                                    </span>
                                </span>
                                <span className="shrink-0 text-end text-sm tabular-nums">
                                    {student.owed > 0 ? (
                                        <span className="text-foreground">Owes {formatPeso(student.owed)}</span>
                                    ) : (
                                        <span className="text-muted-foreground">Nothing owed</span>
                                    )}
                                </span>
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}
