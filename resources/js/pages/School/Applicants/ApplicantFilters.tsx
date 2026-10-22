import type { FormEvent } from 'react';
import { Button, FilterBar, Input, Select } from '@/components/ui';

/** Searching the list, and narrowing it to one school year. */
export function ApplicantFilters({
    search,
    year,
    schoolYears,
    onSearchChange,
    onSearch,
    onYearChange,
}: {
    search: string;
    year: number | null;
    schoolYears: { id: number; name: string }[];
    onSearchChange: (search: string) => void;
    onSearch: () => void;
    onYearChange: (year: number | null) => void;
}) {
    const submit = (event: FormEvent) => {
        event.preventDefault();
        onSearch();
    };

    return (
        <FilterBar>
            <form onSubmit={submit} className="flex flex-wrap items-center gap-2">
                <div className="w-64">
                    <Input
                        aria-label="Search applicants"
                        placeholder="Student, guardian or reference number"
                        value={search}
                        onChange={(event) => onSearchChange(event.target.value)}
                    />
                </div>
                <Button type="submit" variant="secondary">
                    Search
                </Button>
            </form>

            <div className="w-48">
                <Select
                    aria-label="School year"
                    value={year === null ? '' : String(year)}
                    options={[
                        { value: '', label: 'Every school year' },
                        ...schoolYears.map((option) => ({
                            value: String(option.id),
                            label: option.name,
                        })),
                    ]}
                    onChange={(event) =>
                        onYearChange(event.target.value ? Number(event.target.value) : null)
                    }
                />
            </div>
        </FilterBar>
    );
}
