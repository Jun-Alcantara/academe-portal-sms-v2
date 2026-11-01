import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { SearchInput } from '@/components/ui';
import { StudentMatches, type FoundStudent } from './StudentMatches';

/** How long typing has to pause before the students are searched, in milliseconds. */
const SEARCH_PAUSE = 300;

/**
 * Finding a student by name or student number. The matches float under the
 * box like a dropdown's list, and close on Escape or a click elsewhere;
 * typing or coming back to the box opens them again.
 *
 * The search runs on the server: the page is asked for again with what was
 * typed, once typing pauses, and hands back the matches.
 */
export function StudentSearchBox({
    searched,
    students,
}: {
    /** What the page was last searched for. */
    searched: string;
    students: FoundStudent[];
}) {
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
        <div ref={searchRef} className="relative">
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

            {showMatches && searched !== '' && (
                <StudentMatches students={students} search={searched} />
            )}
        </div>
    );
}
