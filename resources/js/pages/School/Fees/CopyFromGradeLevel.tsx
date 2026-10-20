import { useState } from 'react';
import { Alert, Button, Field, Modal, Select, usePrelineInit } from '@/components/ui';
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
    /** The grade levels with something on their list to copy. */
    sources: (GradeLevelProp & { rowCount: number })[];
    /** How many rows this grade level has now, which is what the copy replaces. */
    rowCount: number;
    onCopy: (sourceId: number) => void;
}) {
    const [picked, setPicked] = useState('');
    const available = sources.length > 0;

    /*
     * Preline only wires up an overlay it finds when it scans the page.
     * This one appears later than the panel around it (as soon as some
     * other grade level has a list), so it asks to be wired up itself.
     * Without this the button opens nothing, and says nothing about it.
     */
    usePrelineInit([available, level.id]);

    if (! available) {
        return null;
    }

    return (
        <>
            <Button type="button" variant="ghost" size="sm" data-hs-overlay={`#${COPY_MODAL}`}>
                Copy from another grade
            </Button>

            <Modal
                id={COPY_MODAL}
                title={`Copy a list into ${level.name}`}
                description="Its rows, prices and paid-on-enrollment ticks. Nothing is saved until you press Save."
                footer={
                    <>
                        <Button variant="secondary" data-hs-overlay={`#${COPY_MODAL}`}>
                            Cancel
                        </Button>
                        <Button
                            disabled={picked === ''}
                            data-hs-overlay={`#${COPY_MODAL}`}
                            onClick={() => {
                                onCopy(Number(picked));
                                setPicked('');
                            }}
                        >
                            Copy
                        </Button>
                    </>
                }
            >
                <Field label="Copy from" htmlFor={`${COPY_MODAL}-source`}>
                    <Select
                        id={`${COPY_MODAL}-source`}
                        value={picked}
                        placeholder="Pick a grade level"
                        options={sources.map((source) => ({
                            value: String(source.id),
                            label: `${source.name}: pays for ${source.rowCount}`,
                        }))}
                        onChange={(event) => setPicked(event.target.value)}
                    />
                </Field>

                {rowCount > 0 && (
                    <div className="mt-3">
                        <Alert tone="warning" title={`${level.name} already has a list`}>
                            Its {rowCount} {rowCount === 1 ? 'row' : 'rows'} and their prices will
                            be replaced by the copy.
                        </Alert>
                    </div>
                )}
            </Modal>
        </>
    );
}
