import { Head, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Pagination, Table } from '@/components/ui';
import { SchoolShell } from '../SchoolShell';
import { columns, type StudentRow } from './columns';
import { StudentFilters } from './StudentFilters';

interface Props {
    students: StudentRow[];
    page: number;
    pageCount: number;
    total: number;
    /** Opened fresh, the upcoming school year if there is one, else the running one. */
    filters: { search: string; year: number | null; status: string | null };
    statuses: { value: string; label: string }[];
    schoolYears: { id: number; name: string }[];
    listUrl: string;
    logoutUrl: string;
}

/** How long typing has to pause before the list is searched, in milliseconds. */
const SEARCH_PAUSE = 300;

type Wanted = { search?: string; year?: number | null; status?: string | null; page?: number };

/**
 * The school's students for one school year. Filtered to Pending
 * enrollment, it is everyone approved and still waiting for a section.
 */
export default function Index(props: Props) {
    const [search, setSearch] = useState(props.filters.search);

    const visit = (changes: Wanted) => {
        const wanted: Wanted = { ...props.filters, ...changes };

        router.get(
            props.listUrl,
            {
                ...(wanted.search ? { search: wanted.search } : {}),
                ...(wanted.year ? { year: wanted.year } : {}),
                ...(wanted.status ? { status: wanted.status } : {}),
                ...(changes.page && changes.page > 1 ? { page: changes.page } : {}),
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    // Searched once typing pauses; skipped when the box already matches the list, as on Applicants.
    useEffect(() => {
        if (search.trim() === props.filters.search) {
            return;
        }

        const timer = window.setTimeout(() => visit({ search }), SEARCH_PAUSE);

        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search, props.filters.search]);

    const yearName = props.schoolYears.find((year) => year.id === props.filters.year)?.name;
    const title = yearName ? `Students in ${yearName}` : 'Students';

    return (
        <SchoolShell logoutUrl={props.logoutUrl}>
            <Head title={title} />

            <h1 className="text-foreground text-xl font-semibold">{title}</h1>
            <p className="text-muted-foreground mt-1 text-sm">
                Every student with a record this school year. Filter to Pending enrollment to find
                who is still waiting for a section.
            </p>

            <div className="mt-6">
                <Table
                    toolbar={
                        <StudentFilters
                            search={search}
                            year={props.filters.year}
                            status={props.filters.status}
                            schoolYears={props.schoolYears}
                            statuses={props.statuses}
                            onSearchChange={setSearch}
                            onSearch={() => visit({ search })}
                            onChange={visit}
                        />
                    }
                    columns={columns}
                    rows={props.students}
                    rowKey={(row) => String(row.id)}
                    empty={emptyText(props.filters)}
                />

                {props.total > 0 && (
                    <Pagination
                        page={props.page}
                        pageCount={props.pageCount}
                        total={props.total}
                        onPageChange={(page) => visit({ page })}
                    />
                )}
            </div>
        </SchoolShell>
    );
}

function emptyText(filters: Props['filters']): string {
    if (filters.search || filters.status) {
        return 'No student matches that.';
    }

    return filters.year
        ? 'No students in this school year yet. Approving an application adds one.'
        : 'Your school has no school year to list students for yet.';
}
