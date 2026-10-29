import { Head, Link, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Card, SearchInput, formatPeso } from '@/components/ui';
import { SchoolShell } from '../SchoolShell';

interface FoundStudent {
    id: number;
    name: string;
    number: string | null;
    /** Everything still owed, every school year, in centavos. */
    owed: number;
    url: string;
}

interface CollectProps {
    search: string;
    students: FoundStudent[];
    logoutUrl: string;
}

/** How long typing has to pause before the students are searched, in milliseconds. */
const SEARCH_PAUSE = 300;

/**
 * The cashier's way in: find the student whose family is at the counter.
 * Each match says what they owe, so the right one is easy to pick out.
 */
export default function Collect({ search: searched, students, logoutUrl }: CollectProps) {
    const [search, setSearch] = useState(searched);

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

            <h1 className="text-foreground text-xl font-semibold">Collect payment</h1>
            <p className="text-muted-foreground mt-1 text-sm">
                Find the student by name or student number, then write down what the family paid.
            </p>

            <div className="mt-6 max-w-2xl space-y-4">
                <SearchInput
                    value={search}
                    placeholder="Juan dela Cruz or 2026-0001"
                    aria-label="Search students"
                    autoFocus
                    onChange={(event) => setSearch(event.target.value)}
                />

                {searched !== '' && <Results students={students} search={searched} />}
            </div>
        </SchoolShell>
    );
}

function Results({ students, search }: { students: FoundStudent[]; search: string }) {
    if (students.length === 0) {
        return (
            <p className="text-muted-foreground text-sm">
                No student matches &ldquo;{search}&rdquo;.
            </p>
        );
    }

    return (
        <Card>
            <ul className="divide-card-divider -my-2 divide-y">
                {students.map((student) => (
                    <li key={student.id}>
                        <Link
                            href={student.url}
                            className="hover:bg-muted-hover -mx-2 flex items-center justify-between gap-4 rounded-lg px-2 py-2.5"
                        >
                            <span className="min-w-0">
                                <span className="text-foreground block text-sm font-medium">
                                    {student.name}
                                </span>
                                <span className="text-muted-foreground block text-xs tabular-nums">
                                    {student.number ?? 'No student number yet'}
                                </span>
                            </span>
                            <span className="shrink-0 text-end text-sm tabular-nums">
                                {student.owed > 0 ? (
                                    <span className="text-foreground">Owes {formatPeso(student.owed)}</span>
                                ) : (
                                    <span className="text-muted-foreground">Nothing owed</span>
                                )}
                            </span>
                        </Link>
                    </li>
                ))}
            </ul>
        </Card>
    );
}
