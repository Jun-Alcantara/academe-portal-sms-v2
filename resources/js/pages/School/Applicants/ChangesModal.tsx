import { Modal } from '@/components/ui';
import type { AnswerChange } from './types';

export const CHANGES_MODAL = 'application-changes';

/**
 * The answers a family changed in one go, each before and after, in a box
 * of its own so the history beside it stays short.
 */
export function ChangesModal({ at, changes }: { at: string | null; changes: AnswerChange[] }) {
    return (
        <Modal
            id={CHANGES_MODAL}
            title="Changes sent by the family"
            description={at ?? undefined}
            width="wide"
        >
            <dl className="divide-card-divider divide-y text-sm">
                {changes.map((change) => (
                    <div key={change.label} className="grid gap-x-6 gap-y-1 py-3 sm:grid-cols-[12rem_minmax(0,1fr)]">
                        <dt className="text-muted-foreground">{change.label}</dt>
                        <dd className="space-y-0.5 break-words">
                            <p className="text-muted-foreground line-through">{change.before ?? 'Not given'}</p>
                            <p className="text-foreground font-medium">{change.after ?? 'Not given'}</p>
                        </dd>
                    </div>
                ))}
            </dl>
        </Modal>
    );
}
