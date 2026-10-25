/** One thing that comes in sizes on a plan, with its priced sizes in the school's order. */
export interface SizeGroup {
    feeItemId: number;
    name: string;
    options: { id: number; name: string; price: number }[];
}

/** The size picked for each thing that comes in sizes, as the save sends it. */
export type PickedSizes = Record<string, number>;

/**
 * What every size choice starts on for a plan: the school's own first size,
 * the same as the price cards on the admission form.
 */
export function firstSizes(groups: SizeGroup[] | undefined): PickedSizes {
    const picked: PickedSizes = {};

    for (const group of groups ?? []) {
        picked[String(group.feeItemId)] = group.options[0].id;
    }

    return picked;
}
