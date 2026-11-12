import { useState } from 'react';
import { Alert, Button, Modal, Radio, usePrelineInit } from '@/components/ui';
import { CopyIcon } from '../icons';
import type { GradeLevelProp } from './types';

/** The box that asks which grade level to copy from. */
const COPY_MODAL = 'schedule-copy-from-grade-level';

/**
 * Fill this grade level's list from another one's: rows, prices and
 * paid-on-enrollment ticks.
 *
 * Grade 1 to Grade 6 usually cost the same, so the school prices one of
 * them and copies it across, rather than typing the same list six times.
 *
 * Always on show, even before any level has fees: then it says how the
 * copying works, so the school knows to fill one level first.
 *
 * It replaces what is here. A grade level that already has a list is
 * warned before that happens, but not stopped: overwriting is often the
 * very point. Nothing is written until Save, so a copy that turns out
 * wrong is undone with Discard.
 */
export function CopyFromGradeLevel({
    level,
    sources,
    rowCount,
    onCopy,
}: {
    level: GradeLevelProp;
    /** The grade levels in this school year with fees to copy, and what those fees are. */
    sources: (GradeLevelProp & { feeNames: string[] })[];
    /** How many rows this grade level has now, which is what the copy replaces. */
    rowCount: number;
    onCopy: (sourceId: number) => void;
}) {
    const [picked, setPicked] = useState<number | null>(null);
    const available = sources.length > 0;

    /*
     * Preline only wires up an overlay it finds when it scans the page, and
     * this one is rebuilt for each grade level, so it asks to be wired up.
     */
    usePrelineInit([available, level.id]);

    return (
        <>
            <Button type="button" variant="secondary" size="sm" data-hs-overlay={`#${COPY_MODAL}`}>
                <CopyIcon />
                Copy from another level
            </Button>

            <Modal
                id={COPY_MODAL}
                title={`Copy fees into ${level.name}`}
                description={
                    available
                        ? 'Its fees, prices and paid-on-enrollment ticks. Nothing is saved until you press Save.'
                        : undefined
                }
                footer={
                    available ? (
                        <>
                            <Button variant="secondary" data-hs-overlay={`#${COPY_MODAL}`}>
                                Cancel
                            </Button>
                            <Button
                                disabled={picked === null}
                                data-hs-overlay={`#${COPY_MODAL}`}
                                onClick={() => {
                                    if (picked !== null) {
                                        onCopy(picked);
                                        setPicked(null);
                                    }
                                }}
                            >
                                Copy
                            </Button>
                        </>
                    ) : (
                        <Button data-hs-overlay={`#${COPY_MODAL}`}>Got it</Button>
                    )
                }
            >
                {available ? (
                    <>
                        <fieldset className="space-y-3">
                            <legend className="text-foreground mb-2 text-sm font-medium">
                                Copy from
                            </legend>
                            {sources.map((source) => (
                                <Radio
                                    key={source.id}
                                    id={`${COPY_MODAL}-${source.id}`}
                                    name={`${COPY_MODAL}-source`}
                                    checked={picked === source.id}
                                    onChange={() => setPicked(source.id)}
                                    label={source.name}
                                    help={listed(source.feeNames)}
                                />
                            ))}
                        </fieldset>

                        {rowCount > 0 && (
                            <div className="mt-4">
                                <Alert tone="warning" title={`${level.name} already has fees`}>
                                    Its {rowCount} {rowCount === 1 ? 'row' : 'rows'} and their
                                    prices will be replaced by the copy.
                                </Alert>
                            </div>
                        )}
                    </>
                ) : (
                    <Alert tone="info" title="No grade level has fees yet">
                        Add fees to one grade level first with Add fees. Then come back here on each
                        of the other levels to copy them over, instead of adding them again.
                    </Alert>
                )}
            </Modal>
        </>
    );
}

/** "Tuition, Miscellaneous, Books and 2 more". */
function listed(names: string[]): string {
    const first = names.slice(0, 4).join(', ');

    return names.length > 4 ? `${first} and ${names.length - 4} more` : first;
}
