import { useState } from 'react';
import { Alert, Button, Modal, openOverlay, usePrelineInit } from '@/components/ui';
import { LayersIcon } from '../icons';
import type { GradeLevelProp } from './types';

/** Asks before a level that already has fees is replaced. */
const APPLY_MODAL = 'schedule-apply-to-group';
/** Says which levels were given the fees, once they have been. */
const DONE_MODAL = 'schedule-applied-to-group';

/**
 * "Apply these fees to all Elementary": hands this grade level's list to
 * every other level in its group, rows, prices and paid-on-enrollment
 * ticks, the same as Copy does one at a time.
 *
 * Levels with nothing on their list yet are filled straight away. If any
 * already have fees, it asks first, naming them, since those are replaced.
 * Either way a box then names every level that was filled, since most of
 * them are off screen. Nothing is written until Save.
 */
export function ApplyToGroup({
    level,
    groupName,
    targets,
    onApply,
}: {
    level: GradeLevelProp;
    groupName: string;
    /** The other levels in the group, and whether anything is on their list. */
    targets: (GradeLevelProp & { hasFees: boolean })[];
    onApply: (targetIds: number[]) => void;
}) {
    const [appliedTo, setAppliedTo] = useState<string[]>([]);
    const replaced = targets.filter((target) => target.hasFees);
    const asks = replaced.length > 0;

    const apply = () => {
        onApply(targets.map((target) => target.id));
        setAppliedTo(targets.map((target) => target.name));
        // After the box that asked, if there was one, has finished closing.
        window.setTimeout(() => openOverlay(DONE_MODAL), 300);
    };

    /* Rebuilt for each grade level, so it asks Preline to wire it up again. */
    usePrelineInit([level.id, asks]);

    // The only level in its group: there is no one to apply to.
    if (targets.length === 0) {
        return null;
    }

    return (
        <>
            <Button
                type="button"
                variant="secondary"
                size="sm"
                {...(asks ? { 'data-hs-overlay': `#${APPLY_MODAL}` } : { onClick: apply })}
            >
                <LayersIcon />
                Apply these fees to all {groupName}
            </Button>

            {asks && (
                <Modal
                    id={APPLY_MODAL}
                    title={`Apply ${level.name}'s fees to all ${groupName}?`}
                    description="Its fees, prices and paid-on-enrollment ticks. Nothing is saved until you press Save."
                    footer={
                        <>
                            <Button variant="secondary" data-hs-overlay={`#${APPLY_MODAL}`}>
                                Cancel
                            </Button>
                            <Button data-hs-overlay={`#${APPLY_MODAL}`} onClick={apply}>
                                Apply to all {groupName}
                            </Button>
                        </>
                    }
                >
                    <Alert tone="warning" title="Some of these levels already have fees">
                        {listed(replaced.map((target) => target.name))}{' '}
                        {replaced.length === 1
                            ? 'has its own list. It'
                            : 'have their own lists. They'}{' '}
                        will be replaced by {level.name}&rsquo;s.
                    </Alert>
                </Modal>
            )}

            <Modal
                id={DONE_MODAL}
                title="Fees applied"
                footer={<Button data-hs-overlay={`#${DONE_MODAL}`}>OK</Button>}
            >
                <p>
                    {level.name}&rsquo;s fees were applied to {listed(appliedTo)}.
                </p>
                <p className="text-muted-foreground mt-2">
                    Nothing is saved yet. Check them, then press Save.
                </p>
            </Modal>
        </>
    );
}

/** "Grade 3, Grade 4 and Grade 5". */
function listed(names: string[]): string {
    return names.length <= 1
        ? (names[0] ?? '')
        : `${names.slice(0, -1).join(', ')} and ${names[names.length - 1]}`;
}
