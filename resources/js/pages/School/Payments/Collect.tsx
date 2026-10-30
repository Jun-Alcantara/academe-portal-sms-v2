import { Head, router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { SearchInput } from '@/components/ui';
import { SchoolShell } from '../SchoolShell';
import { RecentPayments, type RecentPayment } from './RecentPayments';
import { StudentMatches, type FoundStudent } from './StudentMatches';

interface CollectProps {
    search: string;
    students: FoundStudent[];
    /** The latest payments the person at the counter recorded, newest first. */
    recentPayments: RecentPayment[];
    logoutUrl: string;
}

/** How long typing has to pause before the students are searched, in milliseconds. */
const SEARCH_PAUSE = 300;

/**
 * The cashier's way in: find the student whose family is at the counter.
 * The matches float under the search box like a dropdown's list, and close
 * on Escape or a click elsewhere; typing or coming back to the box opens
 * them again. Under the search, the payments they recorded last.
 */
export default function Collect({ search: searched, students, recentPayments, logoutUrl }: CollectProps) {
    const [search, setSearch] = useState(searched);
    const [showMatches, setShowMatches] = useState(true);
    const searchRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        const closeOutside = (event: MouseEvent) => {
            if (!searchRef.current?.contains(event.target as Node)) {
                setShowMatches(false);
            }
        };

        document.addEventListener('mousedown', closeOutside);

        return () => document.removeEventListener('mousedown', closeOutside);
    }, []);

    useEffect(() => {
        if (search.trim() === searched) {
            return;
        }

        const timer = window.setTimeout(
            () =>
                router.get(
                    window.location.pathname,
                    search.trim() === '' ? {} : { search: search.trim() },
                    { preserveState: true, replace: true },
                ),
            SEARCH_PAUSE,
        );

        return () => window.clearTimeout(timer);
    }, [search, searched]);

    return (
        <SchoolShell logoutUrl={logoutUrl}>
            <Head title="Collect payment" />

            {/* One centred column; the words in it still start on the left. */}
            <div className="mx-auto max-w-2xl">
                <h1 className="text-foreground text-xl font-semibold">Collect payment</h1>
                <p className="text-muted-foreground mt-1 text-sm">
                    Find the student by name or student number, then write down what the family paid.
                </p>
            </div>

            <div ref={searchRef} className="relative mx-auto mt-6 max-w-2xl">
                <SearchInput
                    fullWidth
                    value={search}
                    placeholder="Juan dela Cruz or 2026-0001"
                    aria-label="Search students"
                    autoFocus
                    onFocus={() => setShowMatches(true)}
                    onKeyDown={(event) => event.key === 'Escape' && setShowMatches(false)}
                    onChange={(event) => {
                        setSearch(event.target.value);
                        setShowMatches(true);
                    }}
                />

                {showMatches && searched !== '' && <StudentMatches students={students} search={searched} />}
            </div>

            <div className="mx-auto mt-8 max-w-2xl">
                <RecentPayments payments={recentPayments} />
            </div>
        </SchoolShell>
    );
}
