import type { Ref } from 'react';
import { PillButton, StairMeter } from '@/components/ui';

interface GettingStartedPillProps {
    doneCount: number;
    total: number;
    onShow: () => void;
    ref?: Ref<HTMLButtonElement>;
}

/**
 * What stays of the card once it is hidden, beside the welcome: a tiny stair
 * meter and the count, so hiding never loses track of what is left, and one
 * press brings the card back.
 */
export function GettingStartedPill({ doneCount, total, onShow, ref }: GettingStartedPillProps) {
    return (
        <PillButton
            ref={ref}
            leading={<StairMeter done={doneCount} total={total} size="sm" />}
            label="Getting started"
            detail={`${doneCount} of ${total} done`}
            actionLabel="Show"
            onClick={onShow}
        />
    );
}
