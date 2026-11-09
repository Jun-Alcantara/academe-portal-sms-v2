import { Alert, Button, MasterDetail, MasterDetailEmpty } from '@/components/ui';
import { CopyOfferNote } from './CopyOfferNote';
import { GradeLevelList } from './GradeLevelList';
import { GradeLevelSections } from './GradeLevelSections';
import type { AdviserOption, CopyOffer, GradeLevel, SectionInput } from './types';
import { useYearSections } from './useYearSections';

/**
 * The sections of one school year that may still change, laid out like the
 * Grade levels screen: the grade levels in use down the left, the open one's
 * sections beside it. One Save writes every grade level's changes at once.
 *
 * What it holds, and why a save can be refused, is in useYearSections.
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
    const { rows, saved, open } = editor;
    const rowsOf = (levelId: number) => rows[levelId] ?? [];

    return (
        <form
            onSubmit={(event) => {
                event.preventDefault();
                editor.save();
            }}
        >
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

            <MasterDetail
                list={
                    <GradeLevelList
                        gradeLevels={gradeLevels}
                        rowsOf={rowsOf}
                        openId={open?.id ?? null}
                        isChanged={(id) =>
                            JSON.stringify(rowsOf(id)) !== JSON.stringify(saved[id] ?? [])
                        }
                        hasError={(id) =>
                            rowsOf(id).some((row) => editor.rowErrors[row.key] !== undefined)
                        }
                        onOpen={editor.openLevel}
                    />
                }
                detail={
                    open === null ? (
                        <MasterDetailEmpty>
                            No grade levels are in use. Add them on the Grade levels screen first.
                        </MasterDetailEmpty>
                    ) : (
                        <GradeLevelSections
                            level={open}
                            rows={rowsOf(open.id)}
                            advisers={advisers}
                            onChange={(next) => editor.setLevelRows(open.id, next)}
                            errorFor={(key) => editor.rowErrors[key]}
                        />
                    )
                }
            />

            <div className="mt-6 flex items-center gap-2">
                <Button type="submit" disabled={editor.processing || !editor.changed}>
                    {editor.processing ? 'Saving…' : `Save sections for ${yearName}`}
                </Button>

                {editor.changed && (
                    <Button
                        type="button"
                        variant="ghost-destructive"
                        disabled={editor.processing}
                        onClick={editor.discard}
                    >
                        Discard
                    </Button>
                )}
            </div>
        </form>
    );
}
