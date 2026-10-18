import { router } from '@inertiajs/react';
import { Select } from '@/components/ui';

export interface SchoolYearOption {
    id: number;
    name: string;
}

/**
 * Which school year's due dates are on screen.
 *
 * The year is carried in the address rather than in the page's own state,
 * so a refreshed or bookmarked screen comes back to the year that was being
 * worked on — and so the server, which is the one that knows whether there
 * is a year behind it to copy from, is asked afresh each time.
 */
export function SchoolYearPicker({
    current,
    years,
}: {
    current: SchoolYearOption;
    years: SchoolYearOption[];
}) {
    return (
        <Select
            aria-label="School year"
            value={String(current.id)}
            options={years.map((year) => ({ value: String(year.id), label: year.name }))}
            onChange={(event) => router.get(window.location.pathname, { year: event.target.value })}
        />
    );
}
