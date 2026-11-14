import type { RowsByLevel } from './rows';
import type { GradeLevel, SectionPayload } from './types';

/**
 * The year's sections as the server takes them, in grade order, with the
 * key of the row each one came from at the same index. The server names a
 * refused row by its place in the list, and the key is how that finds its
 * way back to the row on screen.
 *
 * A row added and left blank is dropped, as nothing was meant by it. A
 * saved section whose name was cleared is still sent, so it is refused
 * with a message rather than quietly removed. A copied section that was
 * unticked is dropped too, so it is simply not made.
 */
export function toPicture(
    gradeLevels: GradeLevel[],
    rows: RowsByLevel,
): { rowKeys: string[]; sections: SectionPayload[] } {
    const picked = gradeLevels.flatMap((level) =>
        (rows[level.id] ?? [])
            .filter((row) => !row.offered || row.ticked)
            .filter((row) => row.id !== null || row.name.trim() !== '')
            .map((row) => ({
                key: row.key,
                section: {
                    id: row.id,
                    grade_level_id: level.id,
                    name: row.name.trim(),
                    adviser_id: row.adviserId,
                    // Blank is no limit. Anything else goes as typed, for the server to judge.
                    seats: row.seats.trim() === '' ? null : Number(row.seats),
                },
            })),
    );

    return {
        rowKeys: picked.map((entry) => entry.key),
        sections: picked.map((entry) => entry.section),
    };
}

/**
 * The server's messages about single rows ("sections.3.name"), keyed by the
 * row they are about. The first message about a row wins.
 */
export function errorsByRow(
    errors: Record<string, string>,
    rowKeys: string[],
): Record<string, string> {
    const byRow: Record<string, string> = {};

    for (const [field, message] of Object.entries(errors)) {
        const index = /^sections\.(\d+)\./.exec(field)?.[1];
        const key = index === undefined ? undefined : rowKeys[Number(index)];

        if (key !== undefined && byRow[key] === undefined) {
            byRow[key] = message;
        }
    }

    return byRow;
}
