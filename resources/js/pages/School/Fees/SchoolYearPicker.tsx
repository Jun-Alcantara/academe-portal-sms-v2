import type { VisitOptions } from '@inertiajs/core';
import { router } from '@inertiajs/react';
import { Select } from '@/components/ui';

export interface SchoolYearOption {
    id: number;
    name: string;
    /** Sent where due dates are picked, so their calendar opens in the right year. */
    startsOn?: string;
    /** Sent where ready-made plans are dated, so their last payment stays inside the year. */
    endsOn?: string;
}

/**
 * Which school year's due dates are on screen.
 *
 * The year is carried in the address rather than in the page's own state,
 * so a refreshed or bookmarked screen comes back to the year that was being
 * worked on, and so the server, which is the one that knows whether there
 * is a year behind it to copy from, is asked afresh each time.
 */
export function SchoolYearPicker({
    current,
    years,
    id,
    visit,
}: {
    current: SchoolYearOption;
    years: SchoolYearOption[];
    /** For a visible label to point at. Left out, it names itself. */
    id?: string;
    /**
     * For a screen that should keep its place across the switch, such as
     * the plan that is open. Left out, the screen starts afresh.
     */
    visit?: VisitOptions;
}) {
    return (
        <Select
            id={id}
            aria-label={id === undefined ? 'School year' : undefined}
            value={String(current.id)}
            options={years.map((year) => ({ value: String(year.id), label: year.name }))}
            onChange={(event) =>
                router.get(window.location.pathname, { year: event.target.value }, visit)
            }
        />
    );
}
