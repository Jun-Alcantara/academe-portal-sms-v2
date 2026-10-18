import type { AddableRow, PlanProp } from './types';

/** Everything the schedule screen holds that the server has not seen. */
export interface ScheduleDraftState {
    added: Set<string>;
    removed: Set<string>;
    prices: Record<string, number | null>;
    marks: Record<string, boolean>;
}

/** What the copy needs to read, as the screen currently has it. */
export interface ScheduleReader {
    rowsFor: (gradeLevelId: number) => AddableRow[];
    priceAt: (gradeLevelId: number, rowKey: string, planId: number) => number | null;
    isUpfront: (gradeLevelId: number, rowKey: string) => boolean;
    isSaved: (gradeLevelId: number, rowKey: string) => boolean;
    savedPrice: (gradeLevelId: number, rowKey: string, planId: number) => number | null;
    savedUpfront: (gradeLevelId: number, rowKey: string) => boolean;
}

/**
 * One grade level's list made into a copy of another's: the same rows,
 * the same prices on every plan, the same paid-on-enrollment ticks.
 *
 * Grade 1 to Grade 6 usually cost the same, and typing six identical
 * lists is the kind of work that goes wrong on the fourth one.
 *
 * It REPLACES the target's list rather than adding to it. A row the
 * target had that the source does not is taken off; a price the source
 * leaves blank is cleared. What lands is the source exactly.
 *
 * Only drafts, nothing written. The school reads the result and presses
 * Save like any other change — and a draft that happens to match what is
 * already saved is dropped, so the Save count stays true.
 */
export function copyGradeLevel(
    state: ScheduleDraftState,
    read: ScheduleReader,
    plans: PlanProp[],
    sourceId: number,
    targetId: number,
): ScheduleDraftState {
    const at = (rowKey: string) => `${targetId}|${rowKey}`;
    const added = new Set(state.added);
    const removed = new Set(state.removed);
    const prices = { ...state.prices };
    const marks = { ...state.marks };

    const source = read.rowsFor(sourceId);
    const sourceKeys = new Set(source.map((row) => row.key));

    // Off the list: whatever the target has that the source does not.
    for (const row of read.rowsFor(targetId)) {
        if (sourceKeys.has(row.key)) {
            continue;
        }

        added.delete(at(row.key));
        delete marks[at(row.key)];
        dropPrices(prices, at(row.key));

        if (read.isSaved(targetId, row.key)) {
            removed.add(at(row.key));
        }
    }

    for (const row of source) {
        const saved = read.isSaved(targetId, row.key);

        removed.delete(at(row.key));

        if (! saved) {
            added.add(at(row.key));
        }

        for (const plan of plans) {
            const cell = `${at(row.key)}|${plan.id}`;
            const centavos = read.priceAt(sourceId, row.key, plan.id);
            const unchanged = saved && centavos === read.savedPrice(targetId, row.key, plan.id);

            if (unchanged || (! saved && centavos === null)) {
                delete prices[cell];
            } else {
                prices[cell] = centavos;
            }
        }

        const upfront = read.isUpfront(sourceId, row.key);

        if (saved && upfront === read.savedUpfront(targetId, row.key)) {
            delete marks[at(row.key)];
        } else {
            marks[at(row.key)] = upfront;
        }
    }

    return { added, removed, prices, marks };
}

function dropPrices(prices: Record<string, number | null>, rowAt: string): void {
    for (const key of Object.keys(prices)) {
        if (key.startsWith(`${rowAt}|`)) {
            delete prices[key];
        }
    }
}
