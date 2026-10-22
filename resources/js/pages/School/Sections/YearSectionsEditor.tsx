import { router } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { Alert, Button } from '@/components/ui';
import { useUnsavedChangesGuard } from '../Fees/useUnsavedChangesGuard';
import { GradeLevelSections } from './GradeLevelSections';
import { errorsByRow, toPicture } from './picture';
import { groupRows, type RowsByLevel } from './rows';
import type { AdviserOption, CopyOffer, GradeLevel, SectionInput } from './types';

/**
 * The sections of one school year that may still change, under each grade
 * level in use.
 *
 * Holds only those sections. Sections under an archived level are drawn
 * apart and never enter this state, so they are never posted back, and the
 * save leaves them exactly as they were.
 */
export function YearSectionsEditor({
    yearName,
    gradeLevels,
    sections,
    advisers,
    saveUrl,
    copyOffer,
}: {
    yearName: string;
    gradeLevels: GradeLevel[];
    sections: SectionInput[];
    advisers: AdviserOption[];
    saveUrl: string;
    /** The running year's sections to start from, for an upcoming year with none. */
    copyOffer: CopyOffer | null;
}) {
    const saved = useMemo(() => groupRows(gradeLevels, sections), [gradeLevels, sections]);
    // Copies start ticked and unsaved, so the year counts as changed until saved or discarded.
    const [rows, setRows] = useState<RowsByLevel>(() =>
        groupRows(gradeLevels, sections, copyOffer?.sections),
    );
    const [rowErrors, setRowErrors] = useState<Record<string, string>>({});
    const [listError, setListError] = useState<string | undefined>();
    const [processing, setProcessing] = useState(false);

    const changed = JSON.stringify(rows) !== JSON.stringify(saved);
    useUnsavedChangesGuard(changed ? 1 : 0, 'change to these sections');

    const save = () => {
        const { rowKeys, sections: picture } = toPicture(gradeLevels, rows);

        setProcessing(true);
        router.post(
            saveUrl,
            { sections: picture },
            {
                preserveScroll: true,
                onError: (errors) => {
                    setRowErrors(errorsByRow(errors, rowKeys));
                    setListError(errors.sections);
                },
                // New sections come back with ids, so the rows are rebuilt from what was saved.
                onSuccess: (page) => {
                    setRows(
                        groupRows(
                            page.props.gradeLevels as GradeLevel[],
                            page.props.sections as SectionInput[],
                        ),
                    );
                    setRowErrors({});
                    setListError(undefined);
                },
                onFinish: () => setProcessing(false),
            },
        );
    };

    return (
        <form
            onSubmit={(event) => {
                event.preventDefault();
                save();
            }}
        >
            {listError && (
                <div className="mb-4">
                    <Alert tone="error" title="These sections were not saved">
                        {listError}
                    </Alert>
                </div>
            )}

            <div className="space-y-3">
                {gradeLevels.map((level) => (
                    <GradeLevelSections
                        key={level.id}
                        level={level}
                        rows={rows[level.id] ?? []}
                        advisers={advisers}
                        onChange={(next) => setRows({ ...rows, [level.id]: next })}
                        errorFor={(key) => rowErrors[key]}
                    />
                ))}
            </div>

            <div className="mt-6 flex items-center gap-2">
                <Button type="submit" disabled={processing || !changed}>
                    {processing ? 'Saving…' : `Save sections for ${yearName}`}
                </Button>

                {changed && (
                    <Button
                        type="button"
                        variant="ghost-destructive"
                        disabled={processing}
                        onClick={() => {
                            setRows(saved);
                            setRowErrors({});
                            setListError(undefined);
                        }}
                    >
                        Discard
                    </Button>
                )}
            </div>
        </form>
    );
}
