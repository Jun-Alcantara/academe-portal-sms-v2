import type { StaffNote } from './types';

const SAID: Record<StaffNote['status'], string> = {
    needs_changes: 'Sent back for changes',
    waiting_list: 'Put on the waiting list',
    submitted: 'Last sent back for changes',
};

/**
 * The latest note sent to the family before a decision: who sent it, when,
 * and what it said. Still shown once the family has sent their changes, so
 * staff can check them against what was asked.
 */
export function StaffNoteSummary({ note }: { note: StaffNote }) {
    return (
        <div className="bg-muted mb-4 rounded-lg px-3 py-2.5 text-sm">
            <p className="text-muted-foreground">
                {SAID[note.status]} by <span className="text-foreground font-medium">{note.by}</span> on{' '}
                {note.on}.
            </p>
            {note.text && <p className="text-foreground mt-1 whitespace-pre-line">{note.text}</p>}
        </div>
    );
}
