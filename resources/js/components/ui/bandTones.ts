/**
 * The fills used to tell neighbouring bands apart in a drawing: groups of
 * grade levels, terms along a year. Shades of the scheme's own colour,
 * alternating light and dark so two side by side never blur together.
 *
 * Each fill comes with the text colour that reads on it, in both themes.
 */
const tones = [
    { fill: 'bg-primary-300 dark:bg-primary-400', text: 'text-primary-950' },
    { fill: 'bg-primary-600 dark:bg-primary-500', text: 'text-primary-foreground' },
    { fill: 'bg-primary-200 dark:bg-primary-300', text: 'text-primary-950' },
    { fill: 'bg-primary-800 dark:bg-primary-700', text: 'text-primary-foreground' },
    { fill: 'bg-primary-400 dark:bg-primary-600', text: 'text-primary-950 dark:text-primary-foreground' },
];

export function bandTone(index: number): { fill: string; text: string } {
    return tones[index % tones.length];
}
