import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { Pagination, Table } from '@/components/ui';
import { SchoolShell } from '../SchoolShell';
import { ApplicantFilters } from './ApplicantFilters';
import { columns, type ApplicantRow } from './columns';

interface Props {
    applications: ApplicantRow[];
    page: number;
    pageCount: number;
    total: number;
    filters: { search: string; year: number | null };
    schoolYears: { id: number; name: string }[];
    listUrl: string;
    logoutUrl: string;
}

/**
 * Every application sent to the school, newest first. Narrowed to one
 * school year, or searched by student, guardian or reference number.
 */
export default function Index(props: Props) {
    const [search, setSearch] = useState(props.filters.search);

    const visit = (changes: { search?: string; year?: number | null; page?: number }) => {
        const wanted = { search: props.filters.search, year: props.filters.year, ...changes };

        router.get(
            props.listUrl,
            {
                ...(wanted.search ? { search: wanted.search } : {}),
                ...(wanted.year ? { year: wanted.year } : {}),
                ...(changes.page && changes.page > 1 ? { page: changes.page } : {}),
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    return (
        <SchoolShell logoutUrl={props.logoutUrl}>
            <Head title="Applicants" />

            <h1 className="text-foreground text-xl font-semibold">Applicants</h1>
            <p className="text-muted-foreground mt-1 text-sm">
                Every application sent to your school online, newest first.
            </p>

            <div className="mt-6">
                <Table
                    toolbar={
                        <ApplicantFilters
                            search={search}
                            year={props.filters.year}
                            schoolYears={props.schoolYears}
                            onSearchChange={setSearch}
                            onSearch={() => visit({ search })}
                            onYearChange={(year) => visit({ year })}
                        />
                    }
                    columns={columns}
                    rows={props.applications}
                    rowKey={(row) => String(row.id)}
                    empty={
                        props.filters.search || props.filters.year
                            ? 'No application matches that.'
                            : 'No applications yet. They appear here as parents send them.'
                    }
                />

                {props.pageCount > 1 && (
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
