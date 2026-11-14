import { bandTone } from './bandTones';

interface TermRibbonProps {
    /** The terms in the order they run. Blank names are drawn as "New term". */
    terms: string[];
    /**
     * How long each term is, in any unit, for a ribbon drawn to scale. Left
     * out, every term gets an equal slice.
     */
    lengths?: number[];
    /** What the ribbon stands for, for anyone not looking at the screen. */
    label: string;
}

/**
 * A school year drawn as a ribbon cut into its terms.
 *
 * "Quarters: Q1, Q2, Q3, Q4" is a list; four slices of one bar is a year.
 * The picture is what makes a "set of terms" make sense at a glance.
 */
export function TermRibbon({ terms, lengths, label }: TermRibbonProps) {
    if (terms.length === 0) {
        return (
            <p className="bg-muted text-muted-foreground rounded-full px-3 py-1.5 text-center text-xs">
                No terms yet
            </p>
        );
    }

    const weights = terms.map((_, index) => Math.max(lengths?.[index] ?? 1, 1));

    return (
        <ol aria-label={label} className="flex h-8 w-full gap-0.5 overflow-hidden rounded-full">
            {terms.map((term, index) => {
                const tone = bandTone(index);
                const name = term.trim() === '' ? 'New term' : term.trim();

                return (
                    <li
                        key={index}
                        title={name}
                        className={`flex min-w-0 items-center justify-center px-2 text-xs font-semibold transition-[flex-grow] duration-300 ${tone.fill} ${tone.text}`}
                        style={{ flexGrow: weights[index], flexBasis: 0 }}
                    >
                        <span className="truncate">{name}</span>
                    </li>
                );
            })}
        </ol>
    );
}
