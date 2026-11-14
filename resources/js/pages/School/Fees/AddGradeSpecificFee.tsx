import { Button, closeOverlay, GradeLevelPicker, Modal, usePrelineInit } from '@/components/ui';
import { PlusIcon } from '../icons';
import type { GradeLevelProp } from './types';

/** The box listing the grade levels to choose from. */
const PICK_MODAL = 'schedule-add-grade-specific-fee';

/**
 * "Add Grade Specific Fee": picks one grade level to charge something on
 * top of what its whole education level pays.
 *
 * Picking it is all this does. The grade level then shows under its
 * education level in the list, opened, and fees are added to it with Add
 * fees like anywhere else.
 */
export function AddGradeSpecificFee({
    levels,
    hasOwnFees,
    onPick,
}: {
    /** Every grade level that can be given fees: in use, in teaching order. */
    levels: GradeLevelProp[];
    /** Whether this grade level already has fees of its own. */
    hasOwnFees: (gradeLevelId: number) => boolean;
    onPick: (gradeLevelId: number) => void;
}) {
    usePrelineInit([levels.length]);

    return (
        <>
            <Button
                type="button"
                variant="ghost-primary"
                size="sm"
                data-hs-overlay={`#${PICK_MODAL}`}
            >
                <PlusIcon />
                Add Grade Specific Fee
            </Button>

            <Modal
                id={PICK_MODAL}
                title="Add Grade Specific Fee"
                description="Pick the grade level. It pays everything its education level pays, plus the fees you add to it."
                footer={
                    <Button variant="secondary" data-hs-overlay={`#${PICK_MODAL}`}>
                        Cancel
                    </Button>
                }
            >
                <GradeLevelPicker
                    groups={inGroups(levels).map((group) => ({
                        ...group,
                        levels: group.levels.map((level) => ({
                            id: level.id,
                            name: level.name,
                            note: hasOwnFees(level.id) ? 'Has its own fees' : undefined,
                        })),
                    }))}
                    onPick={(id) => {
                        closeOverlay(PICK_MODAL);
                        onPick(id);
                    }}
                />
            </Modal>
        </>
    );
}

/** Grade levels arrive in teaching order, so each education level is a run of neighbours. */
function inGroups(levels: GradeLevelProp[]): { key: string; name: string; levels: GradeLevelProp[] }[] {
    const groups: { key: string; name: string; levels: GradeLevelProp[] }[] = [];

    for (const level of levels) {
        const last = groups.at(-1);

        if (last && last.key === String(level.groupId)) {
            last.levels.push(level);
        } else {
            groups.push({ key: String(level.groupId), name: level.group ?? 'Other', levels: [level] });
        }
    }

    return groups;
}
