import type { FormEvent } from 'react';
import { Button, FilterBar, SearchInput, Select } from '@/components/ui';

/** What the year filter sends for "Every school year". The server picks a year when it gets none. */
export const EVERY_YEAR = 'all';

type Choice = { id: number; name: string };

/**
 * Searching the list, and narrowing it to one school year and one grade.
 * The search runs as the person types; the button is for whoever presses
 * it anyway, and sends at once.
 */
export function ApplicantFilters({
    search,
    year,
    grade,
    schoolYears,
    gradeLevels,
    onSearchChange,
    onSearch,
    onChange,
}: {
    search: string;
    year: number | null;
    grade: number | null;
    schoolYears: Choice[];
    gradeLevels: Choice[];
    onSearchChange: (search: string) => void;
    onSearch: () => void;
    onChange: (changes: { year?: number | typeof EVERY_YEAR; grade?: number | null }) => void;
}) {
    const submit = (event: FormEvent) => {
        event.preventDefault();
        onSearch();
    };

    return (
        <FilterBar>
            <form onSubmit={submit} className="flex min-w-0 grow items-center gap-2">
                <SearchInput
                    aria-label="Search applicants"
                    placeholder="Student, guardian or reference number"
                    value={search}
                    onChange={(event) => onSearchChange(event.target.value)}
                />
                <Button type="submit">Search</Button>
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

            <div className="w-40">
                <Select
                    aria-label="Grade"
                    value={grade === null ? '' : String(grade)}
                    options={[{ value: '', label: 'Every grade' }, ...options(gradeLevels)]}
                    onChange={(event) =>
                        onChange({ grade: event.target.value ? Number(event.target.value) : null })
                    }
                />
            </div>
        </FilterBar>
    );
}

function options(choices: Choice[]) {
    return choices.map((choice) => ({ value: String(choice.id), label: choice.name }));
}
