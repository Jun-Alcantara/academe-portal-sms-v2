import { Head, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Pagination, Table } from '@/components/ui';
import { SchoolShell } from '../SchoolShell';
import { ApplicantFilters, EVERY_YEAR } from './ApplicantFilters';
import { countOn, FiltersModal, type MoreFilters } from './FiltersModal';
import { columns, type ApplicantRow } from './columns';

interface Props {
    applications: ApplicantRow[];
    page: number;
    pageCount: number;
    total: number;
    /** The year shown, null for every year. Opened fresh, the latest year taking applications. */
    filters: { search: string; year: number | null } & MoreFilters;
    schoolYears: { id: number; name: string }[];
    gradeLevels: { id: number; name: string }[];
    paymentPlans: { id: number; name: string }[];
    statuses: { value: string; label: string }[];
    listUrl: string;
    logoutUrl: string;
}

/** How long typing has to pause before the list is searched, in milliseconds. */
const SEARCH_PAUSE = 300;

type Wanted = Partial<MoreFilters> & {
    search?: string;
    year?: number | typeof EVERY_YEAR | null;
    page?: number;
};

/**
 * Every application sent to the school, newest first. Narrowed to one
 * school year on the bar, and by grade level, plan, status and when it was
 * sent in the Filters box, or searched by student, guardian or reference
 * number.
 */
export default function Index(props: Props) {
    const [search, setSearch] = useState(props.filters.search);

    const more: MoreFilters = {
        grade: props.filters.grade,
        plan: props.filters.plan,
        status: props.filters.status,
        sentFrom: props.filters.sentFrom,
        sentTo: props.filters.sentTo,
    };

    const visit = (changes: Wanted) => {
        const wanted: Wanted = {
            search: props.filters.search,
            // Always sent, so "every year" is kept rather than falling back to the server's pick.
            year: props.filters.year ?? EVERY_YEAR,
            ...more,
            ...changes,
        };

        router.get(
            props.listUrl,
            {
                ...(wanted.search ? { search: wanted.search } : {}),
                year: wanted.year ?? EVERY_YEAR,
                ...(wanted.grade ? { grade: wanted.grade } : {}),
                ...(wanted.plan ? { plan: wanted.plan } : {}),
                ...(wanted.status ? { status: wanted.status } : {}),
                ...(wanted.sentFrom ? { sent_from: wanted.sentFrom } : {}),
                ...(wanted.sentTo ? { sent_to: wanted.sentTo } : {}),
                ...(changes.page && changes.page > 1 ? { page: changes.page } : {}),
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    /*
     * Searched as the person types, once they pause, so each keystroke is
     * not a trip to the server. Skipped when the box already matches what
     * the list shows, which is also what stops the answer coming back from
     * setting off another search.
     */
    useEffect(() => {
        if (search.trim() === props.filters.search) {
            return;
        }

        const timer = window.setTimeout(() => visit({ search }), SEARCH_PAUSE);

        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search, props.filters.search]);

    const title = heading(props.filters.year, props.schoolYears);

    return (
        <SchoolShell logoutUrl={props.logoutUrl}>
            <Head title={title} />

            <h1 className="text-foreground text-xl font-semibold">{title}</h1>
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
                            filtersOn={countOn(more)}
                            onSearchChange={setSearch}
                            onSearch={() => visit({ search })}
                            onChange={visit}
                        />
                    }
                    columns={columns}
                    rows={props.applications}
                    rowKey={(row) => String(row.id)}
                    empty={emptyText(props.filters)}
                />

                {/* Shown even when everything fits on one page, so the count is always there. */}
                {props.total > 0 && (
                    <Pagination
                        page={props.page}
                        pageCount={props.pageCount}
                        total={props.total}
                        onPageChange={(page) => visit({ page })}
                    />
                )}
            </div>

            <FiltersModal
                value={more}
                gradeLevels={props.gradeLevels}
                paymentPlans={props.paymentPlans}
                statuses={props.statuses}
                onApply={(filters) => visit({ ...filters, page: 1 })}
            />
        </SchoolShell>
    );
}

/** "Applications for 2026-2027", or plain "Applications" across every year. */
function heading(year: number | null, schoolYears: Props['schoolYears']): string {
    const name = schoolYears.find((option) => option.id === year)?.name;

    return name ? `Applications for ${name}` : 'Applications';
}

/** A year is chosen on arrival, so an empty year is not the same as a search that found nothing. */
function emptyText(filters: Props['filters']): string {
    if (filters.search || countOn(filters) > 0) {
        return 'No application matches that.';
    }

    return filters.year
        ? 'No applications for this school year yet.'
        : 'No applications yet. They appear here as parents send them.';
}
