import { router } from '@inertiajs/react';
import { useState } from 'react';
import {
    groupAddableByItem,
    parseScheduleRowKey,
    type AddableItem,
    type AddableRow,
    type PlanProp,
    type Schedules,
} from './types';

/** A row of one grade level's list: the level, then what the row is about. */
const rowAt = (gradeLevelId: number, rowKey: string) => `${gradeLevelId}|${rowKey}`;

/** One cell: that row, then the plan it is priced on. */
const cellAt = (gradeLevelId: number, rowKey: string, planId: number) =>
    `${rowAt(gradeLevelId, rowKey)}|${planId}`;

/**
 * What the schedule of fees screen is holding that the server has not
 * seen yet.
 *
 * Three kinds of change, kept apart because they mean different things:
 * something put on a grade level's list, something taken off it, and a
 * price moved. The Save button counts all three out loud before anyone
 * presses it.
 *
 * The server's answer is the truth and edits sit on top of it, so moving
 * between Grade 1 and Grade 10 to compare them loses nothing.
 *
 * A draft that matches what is already saved is thrown away rather than
 * kept, so typing a price and typing it back leaves the button where it
 * started. The count has to be true or it is worse than no count.
 */
export function useScheduleDrafts({
    schedules,
    addable,
    plans,
    schoolYearId,
    saveUrl,
}: {
    schedules: Schedules;
    addable: AddableRow[];
    plans: PlanProp[];
    schoolYearId: number | null;
    saveUrl: string;
}) {
    const [added, setAdded] = useState<Set<string>>(new Set());
    const [removed, setRemoved] = useState<Set<string>>(new Set());
    const [prices, setPrices] = useState<Record<string, number | null>>({});
    const [processing, setProcessing] = useState(false);

    /** Whether the server already has this row on the grade level's list. */
    const isSaved = (gradeLevelId: number, rowKey: string) =>
        schedules[gradeLevelId]?.[rowKey] !== undefined;

    const savedPrice = (gradeLevelId: number, rowKey: string, planId: number): number | null =>
        schedules[gradeLevelId]?.[rowKey]?.[planId] ?? null;

    const priceAt = (gradeLevelId: number, rowKey: string, planId: number): number | null => {
        const key = cellAt(gradeLevelId, rowKey, planId);

        return key in prices ? prices[key] : savedPrice(gradeLevelId, rowKey, planId);
    };

    /**
     * What is on one grade level's list, in the order the fee items read.
     * Keeping the catalogue's order means a row added now appears where it
     * belongs rather than at the bottom.
     */
    const rowsFor = (gradeLevelId: number): AddableRow[] =>
        addable.filter(
            (row) =>
                (isSaved(gradeLevelId, row.key) || added.has(rowAt(gradeLevelId, row.key))) &&
                ! removed.has(rowAt(gradeLevelId, row.key)),
        );

    /**
     * What this grade level could still be given, gathered into fee
     * items. An item every one of whose choices is already on the list
     * is not offered again.
     */
    const addableFor = (gradeLevelId: number): AddableItem[] => {
        const on = new Set(rowsFor(gradeLevelId).map((row) => row.key));

        return groupAddableByItem(addable.filter((row) => ! on.has(row.key)));
    };

    const touched = new Set<string>([
        ...added,
        ...removed,
        ...Object.keys(prices).map((key) => key.split('|').slice(0, 2).join('|')),
    ]);

    const changedPrices = Object.entries(prices).filter(([key, centavos]) => {
        const [gradeLevelId, rowKey, planId] = key.split('|');

        return centavos !== savedPrice(Number(gradeLevelId), rowKey, Number(planId));
    });

    return {
        rowsFor,
        addableFor,
        priceAt,
        processing,

        addedCount: added.size,
        removedCount: removed.size,
        pricedCount: changedPrices.length,
        unsaved: touched.size,

        /** Whether this grade level is holding anything unsaved. */
        isDirty: (gradeLevelId: number) =>
            [...touched].some((key) => key.startsWith(`${gradeLevelId}|`)),

        /**
         * Put a fee item on a grade level's list — every choice of it at
         * once. A school adds Uniform, not each size in turn.
         *
         * A choice with a price of its own arrives with that price
         * already in every column, so adding a Uniform that comes in
         * three sizes is one click rather than nine numbers. It is an
         * unsaved change like any other, counted before it is written.
         */
        add(gradeLevelId: number, item: AddableItem) {
            const keys = item.rows.map((row) => rowAt(gradeLevelId, row.key));

            setAdded(new Set([...added, ...keys]));
            setRemoved(new Set([...removed].filter((key) => ! keys.includes(key))));

            const seeded = { ...prices };

            for (const row of item.rows) {
                if (row.suggestedCentavos === null) {
                    continue;
                }

                for (const plan of plans) {
                    seeded[cellAt(gradeLevelId, row.key, plan.id)] = row.suggestedCentavos;
                }
            }

            setPrices(seeded);
        },

        /**
         * Take it off the list. A row the server has never seen simply
         * disappears; one it has is marked for removal, prices and all.
         */
        remove(gradeLevelId: number, rowKey: string) {
            const at = rowAt(gradeLevelId, rowKey);

            setAdded(new Set([...added].filter((key) => key !== at)));
            setPrices(
                Object.fromEntries(
                    Object.entries(prices).filter(([key]) => ! key.startsWith(`${at}|`)),
                ),
            );

            if (isSaved(gradeLevelId, rowKey)) {
                setRemoved(new Set(removed).add(at));
            }
        },

        edit(gradeLevelId: number, rowKey: string, planId: number, centavos: number | null) {
            setPrices({ ...prices, [cellAt(gradeLevelId, rowKey, planId)]: centavos });
        },

        save() {
            if (schoolYearId === null || touched.size === 0) {
                return;
            }

            setProcessing(true);

            router.post(
                saveUrl,
                { school_year_id: schoolYearId, rows: toPayload(touched, removed, prices) },
                {
                    preserveScroll: true,
                    // Kept, so the grade level being worked on is still
                    // the one on screen when the answer comes back.
                    preserveState: true,
                    onSuccess: () => {
                        setAdded(new Set());
                        setRemoved(new Set());
                        setPrices({});
                    },
                    onFinish: () => setProcessing(false),
                },
            );
        },

        /** Puts every grade level back to what the server has. */
        discardAll() {
            setAdded(new Set());
            setRemoved(new Set());
            setPrices({});
        },
    };
}

/** The changed rows, in the shape the server takes them. */
function toPayload(
    touched: Set<string>,
    removed: Set<string>,
    prices: Record<string, number | null>,
) {
    return [...touched].map((at) => {
        const [gradeLevelId, rowKey] = at.split('|');
        const gone = removed.has(at);

        return {
            grade_level_id: Number(gradeLevelId),
            ...parseScheduleRowKey(rowKey),
            remove: gone,
            // A row on its way off the list takes its prices with it, so
            // sending any would be asking for them back.
            prices: gone ? {} : pricesUnder(at, prices),
        };
    });
}

/** @return payment plan id to centavos, or null where it was cleared */
function pricesUnder(
    at: string,
    prices: Record<string, number | null>,
): Record<number, number | null> {
    return Object.fromEntries(
        Object.entries(prices)
            .filter(([key]) => key.startsWith(`${at}|`))
            .map(([key, centavos]) => [Number(key.split('|')[2]), centavos]),
    );
}
