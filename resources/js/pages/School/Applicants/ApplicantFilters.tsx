import type { FormEvent } from 'react';
import { Button, FilterBar, SearchInput, Select } from '@/components/ui';
import { FILTERS_ID } from './FiltersModal';

/** What the year filter sends for "Every school year". The server picks a year when it gets none. */
export const EVERY_YEAR = 'all';

type Choice = { id: number; name: string };

/**
 * Searching the list, and narrowing it to one school year. Everything else
 * (grade level, plan, status, when it was sent) is behind Filters, which
 * says how many are on. The search runs as the person types; Enter sends it
 * at once.
 */
export function ApplicantFilters({
    search,
    year,
    schoolYears,
    filtersOn,
    onSearchChange,
    onSearch,
    onChange,
}: {
    search: string;
    year: number | null;
    schoolYears: Choice[];
    /** How many of the box's filters are on. */
    filtersOn: number;
    onSearchChange: (search: string) => void;
    onSearch: () => void;
    onChange: (changes: { year?: number | typeof EVERY_YEAR }) => void;
}) {
    const submit = (event: FormEvent) => {
        event.preventDefault();
        onSearch();
    };

    return (
        <FilterBar>
            <form onSubmit={submit} role="search" className="flex min-w-0 grow items-center">
                <SearchInput
                    aria-label="Search applicants"
                    placeholder="Student, guardian or reference number"
                    value={search}
                    onChange={(event) => onSearchChange(event.target.value)}
                />
            </form>

            <div className="w-44">
                <Select
                    aria-label="School year"
                    value={year === null ? EVERY_YEAR : String(year)}
                    options={[
                        { value: EVERY_YEAR, label: 'Every school year' },
                        ...options(schoolYears),
                    ]}
                    onChange={(event) =>
                        onChange({
                            year:
                                event.target.value === EVERY_YEAR
                                    ? EVERY_YEAR
                                    : Number(event.target.value),
                        })
                    }
                />
            </div>

            <Button variant="secondary" data-hs-overlay={`#${FILTERS_ID}`}>
                {filtersOn > 0 ? `Filters (${filtersOn})` : 'Filters'}
            </Button>
        </FilterBar>
    );
}

function options(choices: Choice[]) {
    return choices.map((choice) => ({ value: String(choice.id), label: choice.name }));
}
