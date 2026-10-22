import { router } from "@inertiajs/react";
import { useMemo, useState } from "react";
import { Alert, Button } from "@/components/ui";
import { useUnsavedChangesGuard } from "../Fees/useUnsavedChangesGuard";
import { CopyOfferNote } from "./CopyOfferNote";
import { GradeLevelSections } from "./GradeLevelSections";
import { errorsByRow, toPicture } from "./picture";
import { groupRows, redrawLevels, type RowsByLevel } from "./rows";
import type {
    AdviserOption,
    CopyOffer,
    GradeLevel,
    SectionInput,
} from "./types";

/**
 * The sections of one school year that may still change, under each grade
 * level in use.
 *
 * Holds only those sections. Sections under an archived level are drawn
 * apart and never enter this state, so they are never posted back, and the
 * save leaves them exactly as they were. The save also names the levels the
 * page was drawn with, so if one was restored since, the server refuses the
 * picture rather than removing that level's sections for being missing.
 * The refusal brings back the levels in use now, and the rows are redrawn
 * for them, keeping the edits, so saving again includes those sections.
 *
 * It also names the version of the sections it was drawn from, so a save
 * made from a page left open while they changed elsewhere, such as in a
 * second tab, is refused instead of undoing that change. That refusal does
 * not redraw anything: the page has to be reloaded, or the edits discarded.
 */
export function YearSectionsEditor({
    yearName,
    gradeLevels,
    sections,
    advisers,
    saveUrl,
    copyOffer,
    sectionsVersion,
}: {
    yearName: string;
    gradeLevels: GradeLevel[];
    sections: SectionInput[];
    advisers: AdviserOption[];
    saveUrl: string;
    /** The running year's sections to start from, for an upcoming year with none. */
    copyOffer: CopyOffer | null;
    /** The version of the year's sections this page was drawn from. */
    sectionsVersion: string;
}) {
    const saved = useMemo(
        () => groupRows(gradeLevels, sections),
        [gradeLevels, sections],
    );
    // Copies start ticked and unsaved, so the year counts as changed until saved or discarded.
    const [rows, setRows] = useState<RowsByLevel>(() =>
        groupRows(gradeLevels, sections, copyOffer?.sections),
    );
    const [drawnWith, setDrawnWith] = useState(() =>
        gradeLevels.map((level) => level.id),
    );
    /*
     * Held, not read from the props each time: a refused save brings back
     * the version as it is now, and saving these rows against that would
     * undo whatever changed. It moves on only when the rows are redrawn
     * from the server, after a save or a discard.
     */
    const [drawnFrom, setDrawnFrom] = useState(sectionsVersion);
    const [rowErrors, setRowErrors] = useState<Record<string, string>>({});
    const [listError, setListError] = useState<string | undefined>();
    const [processing, setProcessing] = useState(false);

    // A refused save brings back the levels in use now. The rows follow them
    // here, so the next save is a picture of every level actually in use.
    const levelIds = gradeLevels.map((level) => level.id);

    if (levelIds.join() !== drawnWith.join()) {
        setRows(redrawLevels(gradeLevels, drawnWith, rows, saved));
        setDrawnWith(levelIds);
    }

    const changed = JSON.stringify(rows) !== JSON.stringify(saved);
    useUnsavedChangesGuard(changed ? 1 : 0, "change to these sections");
    // The note only fits while offered rows are on screen, not after they were saved or removed.
    const holdingOfferedRows = Object.values(rows).some((list) =>
        list.some((row) => row.offered),
    );

    const save = () => {
        const { rowKeys, sections: picture } = toPicture(gradeLevels, rows);

        setProcessing(true);
        router.post(
            saveUrl,
            {
                grade_level_ids: drawnWith,
                sections_version: drawnFrom,
                sections: picture,
            },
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
                    setDrawnFrom(page.props.sectionsVersion as string);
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
            {holdingOfferedRows && copyOffer !== null && (
                <div className="mb-4">
                    <CopyOfferNote offer={copyOffer} yearName={yearName} />
                </div>
            )}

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
                        onChange={(next) =>
                            setRows({ ...rows, [level.id]: next })
                        }
                        errorFor={(key) => rowErrors[key]}
                    />
                ))}
            </div>

            <div className="mt-6 flex items-center gap-2">
                <Button type="submit" disabled={processing || !changed}>
                    {processing ? "Saving…" : `Save sections for ${yearName}`}
                </Button>

                {changed && (
                    <Button
                        type="button"
                        variant="ghost-destructive"
                        disabled={processing}
                        onClick={() => {
                            setRows(saved);
                            setDrawnFrom(sectionsVersion);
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
