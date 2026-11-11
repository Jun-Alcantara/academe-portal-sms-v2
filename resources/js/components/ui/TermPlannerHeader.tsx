import { monthsOf, type Week } from './schoolDays';

/**
 * The top of a drawn year: month names, and under each its weeks, W1, W2…
 * Both rows sit on the same grid of school days as the bars below, so a
 * week's column lines up with the days a bar covers.
 */
export function TermPlannerHeader({ weeks, dayCount }: { weeks: Week[]; dayCount: number }) {
    const grid = { gridTemplateColumns: `repeat(${dayCount}, minmax(0, 1fr))` };

    return (
        <div aria-hidden="true">
            <div className="grid" style={grid}>
                {monthsOf(weeks).map((month) => (
                    <span
                        key={`${month.month}-${month.first}`}
                        className="text-foreground truncate border-s border-border px-1 text-center text-xs font-medium"
                        style={{
                            gridColumn: `${month.first + 1} / span ${month.length}`,
                        }}
                    >
                        {month.month}
                    </span>
                ))}
            </div>

            <div className="grid border-b border-foreground/60" style={grid}>
                {weeks.map((week) => (
                    <span
                        key={week.first}
                        className="text-muted-foreground border-s border-border py-0.5 text-center text-[11px]"
                        style={{
                            gridColumn: `${week.first + 1} / span ${week.length}`,
                        }}
                    >
                        {week.length >= 3 ? week.label : ''}
                    </span>
                ))}
            </div>
        </div>
    );
}

/** The faint week lines behind each row, so a bar's ends can be read against the weeks. */
export function WeekLines({ weeks, dayCount }: { weeks: Week[]; dayCount: number }) {
    return (
        <div
            className="pointer-events-none absolute inset-0 grid"
            style={{
                gridTemplateColumns: `repeat(${dayCount}, minmax(0, 1fr))`,
            }}
        >
            {weeks.map((week) => (
                <span
                    key={week.first}
                    className="border-s border-border"
                    style={{
                        gridColumn: `${week.first + 1} / span ${week.length}`,
                    }}
                />
            ))}
        </div>
    );
}
