import type { FormEvent } from 'react';
import { FilterBar, SearchInput, Select } from '@/components/ui';

type Choice = { id: number; name: string };

/**
 * Searching the students list, and narrowing it to one school year and one
 * status. The search runs as the person types; Enter sends it at once.
 */
export function StudentFilters({
    search,
    year,
    status,
    schoolYears,
    statuses,
    onSearchChange,
    onSearch,
    onChange,
}: {
    search: string;
    year: number | null;
    status: string | null;
    schoolYears: Choice[];
    statuses: { value: string; label: string }[];
    onSearchChange: (search: string) => void;
    onSearch: () => void;
    onChange: (changes: { year?: number; status?: string | null }) => void;
}) {
    const submit = (event: FormEvent) => {
        event.preventDefault();
        onSearch();
    };

    return (
        <FilterBar>
            <form onSubmit={submit} role="search" className="flex min-w-0 grow items-center">
                <SearchInput
                    aria-label="Search students"
                    placeholder="Name or student number"
                    value={search}
                    onChange={(event) => onSearchChange(event.target.value)}
                />
            </form>

            <div className="w-40">
                <Select
                    aria-label="School year"
                    value={year === null ? '' : String(year)}
                    options={schoolYears.map((choice) => ({
                        value: String(choice.id),
                        label: choice.name,
                    }))}
                    onChange={(event) => onChange({ year: Number(event.target.value) })}
                />
            </div>

            <div className="w-48">
                <Select
                    aria-label="Status"
                    value={status ?? ''}
                    options={[{ value: '', label: 'Every status' }, ...statuses]}
                    onChange={(event) => onChange({ status: event.target.value || null })}
                />
            </div>
        </FilterBar>
    );
}
