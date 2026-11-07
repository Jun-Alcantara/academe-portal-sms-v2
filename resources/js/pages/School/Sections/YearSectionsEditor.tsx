import { useState } from 'react';
import { Alert, Button, MasterDetail, MasterDetailEmpty } from '@/components/ui';
import { FeesActions } from '../Fees/FeesActions';
import { FeesSaveBar } from '../Fees/FeesSaveBar';
import { PlusIcon } from '../icons';
import { CopyOfferNote } from './CopyOfferNote';
import { GradeLevelSections } from './GradeLevelSections';
import { newSectionRow, type SectionRowState } from './rows';
import { SectionLevelList } from './SectionLevelList';
import type { AdviserOption, CopyOffer, GradeLevel, SectionInput } from './types';
import { useYearSections } from './useYearSections';

/**
 * The sections of one school year that may still change, under each grade
 * level in use.
 *
 * Laid out like Grade levels: the levels down the left, the open one's
 * sections beside it, Add above the card on the left and Save and Discard
 * above it on the right. See useYearSections for how the save works.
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
    const editor = useYearSections({ gradeLevels, sections, saveUrl, copyOffer, sectionsVersion });
    const { rows, rowErrors } = editor;
    const [selectedId, setSelectedId] = useState(() => gradeLevels[0]?.id ?? null);
    // Falls back to the first level if the open one stopped being in use.
    const selected =
        gradeLevels.find((level) => level.id === selectedId) ?? gradeLevels[0] ?? null;

    const setLevelRows = (levelId: number, next: SectionRowState[]) =>
        editor.setRows({ ...rows, [levelId]: next });

    return (
        <div>
            {editor.holdingOfferedRows && copyOffer !== null && (
                <div className="mb-4">
                    <CopyOfferNote offer={copyOffer} yearName={yearName} />
                </div>
            )}

            {editor.listError && (
                <div className="mb-4">
                    <Alert tone="error" title="These sections were not saved">
                        {editor.listError}
                    </Alert>
                </div>
            )}

            <FeesActions
                left={
                    <Button
                        type="button"
                        variant="ghost-primary"
                        disabled={selected === null}
                        onClick={() =>
                            selected &&
                            setLevelRows(selected.id, [...(rows[selected.id] ?? []), newSectionRow()])
                        }
                    >
                        <PlusIcon />
                        Add a section
                    </Button>
                }
            >
                <FeesSaveBar
                    // Only whether anything changed matters here, as on Grade
                    // levels. The year in the label is the one thing worth
                    // saying, since the picker above can show any year.
                    added={0}
                    updated={editor.changed ? 1 : 0}
                    label={`Save sections for ${yearName}`}
                    processing={editor.processing}
                    onSave={editor.save}
                    onDiscard={editor.discard}
                />
            </FeesActions>

            <MasterDetail
                list={
                    <SectionLevelList
                        levels={gradeLevels}
                        rows={rows}
                        selectedId={selected?.id ?? null}
                        hasError={(levelId) =>
                            (rows[levelId] ?? []).some((row) => rowErrors[row.key] !== undefined)
                        }
                        onSelect={setSelectedId}
                    />
                }
                detail={
                    selected === null ? (
                        <MasterDetailEmpty>
                            Add grade levels first. Sections go inside them.
                        </MasterDetailEmpty>
                    ) : (
                        <GradeLevelSections
                            level={selected}
                            rows={rows[selected.id] ?? []}
                            advisers={advisers}
                            onChange={(next) => setLevelRows(selected.id, next)}
                            errorFor={(key) => rowErrors[key]}
                        />
                    )
                }
            />
        </div>
    );
}
