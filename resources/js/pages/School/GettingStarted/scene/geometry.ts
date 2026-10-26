import type { CSSProperties } from 'react';

/*
 * Every number in the scene is in its own units: the picture is 480 wide
 * and runs from y -80 (the top of the sky) down to 320 (the road).
 */
export const VIEW_BOX = '0 -80 480 400';

/** Where the grass meets the bottom of the stairs. */
export const GROUND = 292;

/** The left edge of the first step. */
export const FOOT = 30;

/** Where the student waits before the first step, clear of the picture's edge, backpack and all. */
const WAITING_AT = 16;

/** How far the stairs run to the edge of the school's hill, and how high they climb to its top. */
const RUN = 264;
const RISE = 168;

/**
 * How steep the stairs are. The same for five steps as for six, because
 * they always run from the same foot to the same hilltop: more steps only
 * makes each one smaller.
 */
export const SLOPE = RISE / RUN;

export interface Stairs {
    count: number;
    width: number;
    height: number;
    /** The left edge of step n, counting from 1. */
    leftOf: (step: number) => number;
    /** The top of step n. Step 0 is the ground. */
    topOf: (step: number) => number;
    /** Where the student stands on step n: its middle. On step 0, on the grass before the first. */
    standX: (step: number) => number;
}

/** The staircase for a list of `count` steps, reaching the school whatever the count. */
export function stairsFor(count: number): Stairs {
    const width = RUN / count;
    const height = RISE / count;

    return {
        count,
        width,
        height,
        leftOf: (step) => FOOT + (step - 1) * width,
        topOf: (step) => GROUND - height * step,
        standX: (step) => (step === 0 ? WAITING_AT : FOOT + (step - 0.5) * width),
    };
}

/** Where the sun (the moon, at night) sits: low at the start, a notch up its arc for every step built. */
export function sunAt(done: number, total: number): { x: number; y: number } {
    const share = total > 0 ? done / total : 0;

    return { x: 52 + 72 * share, y: 206 - 228 * share };
}

/**
 * The inline style for one animated part: when it starts, and any distances
 * that belong to this one instance, which the keyframes read as custom
 * properties.
 */
export function playAt(seconds: number, distances: Record<string, string> = {}): CSSProperties {
    return { animationDelay: `${seconds}s`, ...distances } as CSSProperties;
}
