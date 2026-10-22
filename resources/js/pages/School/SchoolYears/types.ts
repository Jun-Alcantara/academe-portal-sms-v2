/** One school year as the School years screen reads it. */
export interface SchoolYearRow {
    id: number;
    name: string;
    starts_on: string;
    ends_on: string;
    status: 'upcoming' | 'active' | 'closed';
    statusLabel: string;
    /** Saved, but not every term it has to answer for has dates yet. */
    isUnfinished: boolean;
    sectionCount: number;
    dueDateCount: number;
    terms: Record<number, { starts_on: string; ends_on: string }>;
    updateUrl: string;
    closeUrl: string;
    removeUrl: string;
}
