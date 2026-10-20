import { Head, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { Alert, Button } from '@/components/ui';
import { SchoolShell } from '../SchoolShell';
import { SchoolYearForm, type SchoolYearDraft, type TermSet } from './SchoolYearForm';
import { SchoolYearList } from './SchoolYearList';
import type { SchoolYearRow } from './types';

interface Props {
    schoolYears: SchoolYearRow[];
    termSets: TermSet[];
    canAddSchoolYear: boolean;
    storeUrl: string;
    logoutUrl: string;
}

/** Adding, correcting and closing a school's school years, after setup. */
export default function SchoolYears({
    schoolYears,
    termSets,
    canAddSchoolYear,
    storeUrl,
    logoutUrl,
}: Props) {
    /*
     * Null means the list. A row means that year is being corrected, and
     * 'new' means one is being added — one piece of state rather than two
     * booleans that could both be true.
     */
    const [editing, setEditing] = useState<SchoolYearRow | 'new' | null>(null);
    const status = usePage().props.flash.status;
    const successor = schoolYears.find((year) => year.status === 'upcoming') ?? null;

    return (
        <SchoolShell logoutUrl={logoutUrl}>
            <Head title="School years" />

            <div className="flex items-center justify-between gap-x-3">
                <div>
                    <h1 className="text-foreground text-xl font-semibold">School years</h1>
                    <p className="text-muted-foreground mt-1 text-sm">
                        Your school runs one year at a time. Add next year before closing this one.
                    </p>
                </div>

                {editing === null && canAddSchoolYear && (
                    <Button type="button" onClick={() => setEditing('new')}>
                        Add school year
                    </Button>
                )}
            </div>

            {status && (
                <div className="mt-4">
                    <Alert tone="success" title={status} />
                </div>
            )}

            <div className="mt-4">
                {editing === null ? (
                    <SchoolYearList
                        schoolYears={schoolYears}
                        successorName={successor?.name ?? null}
                        onEdit={setEditing}
                    />
                ) : (
                    <SchoolYearForm
                        title={editing === 'new' ? 'Add a school year' : `Edit ${editing.name}`}
                        action={editing === 'new' ? storeUrl : editing.updateUrl}
                        termSets={termSets}
                        draft={draftFrom(editing)}
                        submitLabel={editing === 'new' ? 'Add school year' : 'Save changes'}
                        onDone={() => setEditing(null)}
                    />
                )}
            </div>
        </SchoolShell>
    );
}

/** An empty form for a new year, or the year being corrected as it stands. */
function draftFrom(editing: SchoolYearRow | 'new'): SchoolYearDraft {
    if (editing === 'new') {
        return { name: '', starts_on: '', ends_on: '', terms: {} };
    }

    return {
        name: editing.name,
        starts_on: editing.starts_on,
        ends_on: editing.ends_on,
        terms: editing.terms,
    };
}
