import { Alert } from '@/components/ui';
import type { GroupRow } from './gradeLevelRows';
import type { TermSetOption } from './types';

/**
 * Says what a change of terms reaches before it is saved.
 *
 * A school year records the terms its groups started on, so a change here
 * only reaches years that have not started. The running year keeps the old
 * set, and this note is where that is said out loud.
 */
export function TermSetChangeNote({
    group,
    termSets,
    runningYearName,
    upcomingYearName,
}: {
    group: GroupRow;
    termSets: TermSetOption[];
    runningYearName: string | null;
    upcomingYearName: string | null;
}) {
    const kept = termSets.find((termSet) => termSet.id === group.runningTermSetId);

    if (runningYearName === null || kept === undefined || group.termSetId === '') {
        return null;
    }

    if (String(kept.id) === group.termSetId) {
        return null;
    }

    return (
        <Alert tone="warning" title="A change of terms does not reach the running year">
            Takes effect from {upcomingYearName ?? 'the next school year'}. {runningYearName} keeps{' '}
            {kept.name}.
        </Alert>
    );
}
