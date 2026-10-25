/*
 * The scene's colours that more than one drawing uses.
 *
 * Almost everything is a shade of the scheme's own primary, so the picture
 * follows the scheme. The primary shades do not flip by themselves in dark
 * mode, so every one is paired with its night-time shade here.
 *
 * A few things are fixed colours on purpose, because they are what they are
 * whatever the scheme: brass (the bell, the finials, door knobs), lamplight
 * in the windows at night, and the student's skin. Each still has a dark
 * shade, so it neither glares nor sinks on the night sky.
 */

/** Plastered walls: white by day, the deep primary at night. */
export const WALL = 'fill-card stroke-primary-200 dark:fill-primary-900 dark:stroke-primary-700';

export const ROOF = 'fill-primary-700 dark:fill-primary-600';

/** Eaves, sills and the step under the door. */
export const ROOF_DARK = 'fill-primary-800 dark:fill-primary-700';

/** Capiz panes: pale by day, lit amber at night, someone working late. */
export const WINDOW = 'fill-primary-50 stroke-primary-300 dark:fill-amber-300 dark:stroke-amber-600';
export const WINDOW_LINE = 'stroke-primary-300 dark:stroke-amber-600';

/** Polished brass. */
export const BRASS = 'fill-amber-400 dark:fill-amber-300';
export const BRASS_DARK = 'fill-amber-600 dark:fill-amber-500';
export const BRASS_LINE = 'stroke-amber-600 dark:stroke-amber-500';
