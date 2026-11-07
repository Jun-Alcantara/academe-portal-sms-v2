import { Alert } from '@/components/ui';
import type { GroupRow } from './levelRows';
import type { TermSetOption } from './types';

/**
 * Said when a group's terms no longer match the ones the running year
 * started it on, so nobody reads the change as reaching this year too.
 */
export function TermsChangeAlert({
    row,
    termSets,
    running,
}: {
    row: GroupRow;
    termSets: TermSetOption[];
    running: string | null;
}) {
    const kept = termSets.find((termSet) => termSet.id === row.runningTermSetId);
    const chosen = termSets.find((termSet) => String(termSet.id) === row.termSetId);

    if (running === null || kept === undefined || chosen === undefined || chosen.id === kept.id) {
        return null;
    }

    return (
        <Alert
            tone="warning"
            title={`Terms has been changed to ${chosen.name}, current school year is not affected and will still use ${kept.name}.`}
        />
    );
}
