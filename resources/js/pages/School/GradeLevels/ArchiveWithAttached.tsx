import type { ReactNode } from 'react';
import { Button, Modal, usePrelineInit } from '@/components/ui';
import type { ArchiveInfo } from './gradeLevelRows';

/** Said on a disabled Archive or Restore button. */
export const SAVE_FIRST = 'Save or undo your changes first.';

/**
 * The button that opens an archive confirm. Kept apart from the confirm
 * itself, because a level's button sits in a row that can be dragged, and a
 * dialog inside a draggable row could be dragged along with it.
 */
export function ArchiveTrigger({
    target,
    label,
    disabled,
    children,
}: {
    /** The id of the ArchiveConfirm it opens. */
    target: string;
    label: string;
    /** Set while there are unsaved changes. */
    disabled: boolean;
    children: ReactNode;
}) {
    return (
        <Button
            type="button"
            variant="ghost"
            size="sm"
            aria-label={label}
            title={disabled ? SAVE_FIRST : undefined}
            disabled={disabled}
            data-hs-overlay={`#${target}`}
        >
            {children}
        </Button>
    );
}

/**
 * Archiving a grade level or a group, behind a confirm that says what stays
 * attached to it, or why it cannot be archived at all.
 *
 * Both come from the server, which keeps the same rules when the archive is
 * posted. The confirm is a courtesy; the rule lives in ArchiveGradeLevels.
 */
export function ArchiveConfirm({
    id,
    name,
    archive,
    onConfirm,
    children,
}: {
    /** Stable for the row, so Preline stays wired to it across re-renders. */
    id: string;
    name: string;
    archive: ArchiveInfo;
    onConfirm: () => void;
    /** Anything more to say, such as what goes with a group. */
    children?: ReactNode;
}) {
    /*
     * The rows are rebuilt after every save, archive and restore, and the
     * open group changes, so these dialogs come and go after Preline's own
     * scan of the page.
     */
    usePrelineInit([id, archive.refusal]);

    if (archive.refusal !== null) {
        return (
            <Modal
                id={id}
                title={`${name} cannot be archived`}
                description={archive.refusal}
                footer={
                    <Button variant="secondary" data-hs-overlay={`#${id}`}>
                        Close this message
                    </Button>
                }
            />
        );
    }

    return (
        <Modal
            id={id}
            title={`Archive ${name}?`}
            description="Nothing new can be made for it, and it is skipped in the order of grades. Restore it any time and it comes back in its place."
            footer={
                <>
                    <Button variant="secondary" data-hs-overlay={`#${id}`}>
                        Cancel
                    </Button>
                    <Button variant="destructive" data-hs-overlay={`#${id}`} onClick={onConfirm}>
                        Archive {name}
                    </Button>
                </>
            }
        >
            <div className="space-y-3">
                {children}
                {archive.attached.length === 0 ? (
                    <p>Nothing is attached to it in the running or upcoming school year.</p>
                ) : (
                    <div>
                        <p>Kept exactly as they are:</p>
                        <ul className="mt-1.5 list-disc space-y-0.5 ps-5">
                            {archive.attached.map((entry) => (
                                <li key={entry}>{entry}</li>
                            ))}
                        </ul>
                    </div>
                )}
            </div>
        </Modal>
    );
}
