import { useState } from 'react';

/**
 * Which row of a master list is being worked on.
 *
 * The fiddly parts are the ones worth having in one place: adding puts the
 * cursor in the new row's name, picking another clears that, and removing the
 * row you were on has to leave you somewhere rather than nowhere.
 */
export function useRowSelection<T extends { key: string }>(
    rows: T[],
    setRows: (rows: T[]) => void,
) {
    const [selectedKey, setSelectedKey] = useState<string | null>(rows[0]?.key ?? null);
    /*
     * The row just added. Cleared the moment anything else is picked: a
     * cursor that jumps every time you glance at another row is worse than
     * one that never moves.
     */
    const [focusKey, setFocusKey] = useState<string | null>(null);

    return {
        selectedKey,
        focusKey,
        selected: rows.find((row) => row.key === selectedKey) ?? null,

        select(key: string | null) {
            setSelectedKey(key);
            setFocusKey(null);
        },

        add(row: T) {
            setRows([...rows, row]);
            // Straight to the new one: adding a row you then have to go and
            // find, and click into, is a step backwards.
            setSelectedKey(row.key);
            setFocusKey(row.key);
        },

        remove(key: string) {
            const remaining = rows.filter((row) => row.key !== key);
            setRows(remaining);

            if (selectedKey === key) {
                setSelectedKey(remaining[0]?.key ?? null);
            }
        },
    };
}
