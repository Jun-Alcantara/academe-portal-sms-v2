/**
 * Editable rows for any school screen that builds a list, such as the setup
 * steps, fee items and payment plans.
 *
 * Every row carries a `key` that never changes while the screen is open. The
 * array index will not do: these lists are dragged, so an index names a
 * different row from one render to the next, and React would reuse the wrong
 * input. The server's id cannot do it either, because a row just added does
 * not have one yet.
 */
export interface Row {
    key: string;
    /** Null for a row that has never been saved. */
    id: number | null;
    name: string;
}

let counter = 0;

/** A row the admin has just added, with nothing in it yet. */
export function newRow(name = ''): Row {
    counter += 1;

    return { key: `new-${counter}`, id: null, name };
}

/** Rows as they came from the server. */
export function toRows(items: { id: number; name: string }[]): Row[] {
    return items.map((item) => ({ key: `saved-${item.id}`, id: item.id, name: item.name }));
}

/** The shape the server takes back: the key is ours, and stays here. */
export function toPayload(rows: Row[]): { id: number | null; name: string }[] {
    return rows.map((row) => ({ id: row.id, name: row.name }));
}

/** Replace one row in a list, leaving the rest alone. */
export function replaceRow<T extends { key: string }>(rows: T[], next: T): T[] {
    return rows.map((row) => (row.key === next.key ? next : row));
}

/** Drop one row from a list. */
export function removeRow<T extends { key: string }>(rows: T[], key: string): T[] {
    return rows.filter((row) => row.key !== key);
}
