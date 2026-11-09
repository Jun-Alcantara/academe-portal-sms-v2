import { router } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { useUnsavedChangesGuard } from '../Fees/useUnsavedChangesGuard';
import { errorsByRow, toPicture } from './picture';
import { groupRows, redrawLevels, type RowsByLevel } from './rows';
import type { CopyOffer, GradeLevel, SectionInput } from './types';

/**
 * What the Sections screen holds for one school year: every grade level's
 * rows, which grade level is open, and the one save that writes them all.
 *
 * Holds only the sections that may change. Sections under an archived
 * level are drawn apart and never enter this state, so they are never
 * posted back. The save also names the levels the page was drawn with, so
 * if one was restored since, the server refuses the picture rather than
 * removing that level's sections for being missing. The refusal brings back
 * the levels in use now, and the rows are redrawn for them, keeping the
 * edits, so saving again includes those sections.
 *
 * It also names the version of the sections it was drawn from, so a save
 * made from a page left open while they changed elsewhere, such as in a
 * second tab, is refused instead of undoing that change. That refusal does
 * not redraw anything: the page has to be reloaded, or the edits discarded.
 */
export function useYearSections({
    gradeLevels,
    sections,
    saveUrl,
    copyOffer,
    sectionsVersion,
}: {
    gradeLevels: GradeLevel[];
    sections: SectionInput[];
    saveUrl: string;
    copyOffer: CopyOffer | null;
    sectionsVersion: string;
}) {
    const saved = useMemo(() => groupRows(gradeLevels, sections), [gradeLevels, sections]);
    // Copies start ticked and unsaved, so the year counts as changed until saved or discarded.
    const [rows, setRows] = useState<RowsByLevel>(() =>
        groupRows(gradeLevels, sections, copyOffer?.sections),
    );
    // The first grade level opens on arrival, so the page never starts on an empty panel.
    const [openId, setOpenId] = useState<number | null>(() => gradeLevels[0]?.id ?? null);
    const [drawnWith, setDrawnWith] = useState(() => gradeLevels.map((level) => level.id));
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
    useUnsavedChangesGuard(changed ? 1 : 0, 'change to these sections');

    /** The grade level a row sits under, for sending the eye to a refused one. */
    const levelOf = (rowKey: string) =>
        gradeLevels.find((level) => (rows[level.id] ?? []).some((row) => row.key === rowKey))?.id;

    const save = () => {
        const { rowKeys, sections: picture } = toPicture(gradeLevels, rows);

        setProcessing(true);
        router.post(
            saveUrl,
            { grade_level_ids: drawnWith, sections_version: drawnFrom, sections: picture },
            {
                preserveScroll: true,
                onError: (errors) => {
                    const byRow = errorsByRow(errors, rowKeys);
                    const first = Object.keys(byRow)[0];

                    setRowErrors(byRow);
                    setListError(errors.sections);

                    // Straight to the first grade level the server complained about.
                    if (first !== undefined) {
                        setOpenId(levelOf(first) ?? openId);
                    }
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

    return {
        rows,
        saved,
        open: gradeLevels.find((level) => level.id === openId) ?? null,
        changed,
        processing,
        listError,
        rowErrors,
        // The note only fits while offered rows are on screen, not after they were saved or removed.
        holdingOfferedRows: Object.values(rows).some((list) => list.some((row) => row.offered)),

        openLevel: setOpenId,
        setLevelRows: (levelId: number, next: RowsByLevel[number]) =>
            setRows({ ...rows, [levelId]: next }),
        save,

        discard() {
            setRows(saved);
            setDrawnFrom(sectionsVersion);
            setRowErrors({});
            setListError(undefined);
        },
    };
}
