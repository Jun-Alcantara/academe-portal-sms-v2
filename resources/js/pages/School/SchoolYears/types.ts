import type { TermSet } from './SchoolYearForm';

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
    /**
     * The terms this year has to answer for. A running or closed year keeps
     * the ones it started with, so this can differ from year to year.
     */
    termSets: TermSet[];
    terms: Record<number, { starts_on: string; ends_on: string }>;
    updateUrl: string;
    closeUrl: string;
    removeUrl: string;
}
