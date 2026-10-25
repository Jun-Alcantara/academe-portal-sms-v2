/** One thing that comes in sizes on a plan, with its priced sizes in the school's order. */
export interface SizeGroup {
    feeItemId: number;
    name: string;
    options: { id: number; name: string; price: number }[];
}

/** The size picked for each thing that comes in sizes, as the save sends it. */
export type PickedSizes = Record<string, number>;

/**
 * What every size choice starts on for a plan: the size the parent picked on
 * the admission form, while the plan still prices it, otherwise the school's
 * own first size.
 */
export function firstSizes(
    groups: SizeGroup[] | undefined,
    parents: PickedSizes = {},
): PickedSizes {
    const picked: PickedSizes = {};

    for (const group of groups ?? []) {
        const parentsPick = parents[String(group.feeItemId)];
        const priced = group.options.some((option) => option.id === parentsPick);

        picked[String(group.feeItemId)] = priced ? parentsPick : group.options[0].id;
    }

    return picked;
}
