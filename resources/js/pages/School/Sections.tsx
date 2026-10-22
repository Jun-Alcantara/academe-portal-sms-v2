import { Head } from "@inertiajs/react";
import { Alert } from "@/components/ui";
import {
    SchoolYearPicker,
    type SchoolYearOption,
} from "./Fees/SchoolYearPicker";
import { SchoolShell } from "./SchoolShell";
import { ClosedYear } from "./Sections/ClosedYear";
import { ReadOnlySections } from "./Sections/ReadOnlySections";
import type {
    AdviserOption,
    CopyOffer,
    GradeLevel,
    LevelWithSections,
    SectionInput,
    ShownYear,
} from "./Sections/types";
import { YearSectionsEditor } from "./Sections/YearSectionsEditor";

interface Props {
    /** The year on screen, or null at a school with no school year yet. */
    schoolYear: ShownYear | null;
    /** Every year, newest first, each name already saying its status. */
    schoolYears: SchoolYearOption[];
    /** Grade levels in use, in grade order. */
    gradeLevels: GradeLevel[];
    /** The year's sections under those levels, in the order they were made. */
    sections: SectionInput[];
    /** The year's sections under archived levels, shown and never posted back. */
    archivedSections: LevelWithSections[];
    /** Who can be picked as an adviser: the school's staff who are not deactivated. */
    advisers: AdviserOption[];
    /** The running year's sections, offered to an upcoming year that has none. */
    copyOffer: CopyOffer | null;
    /** A fingerprint of the year's sections, sent back on save. Null with no year. */
    sectionsVersion: string | null;
    saveUrl: string | null;
    logoutUrl: string;
}

const descriptions: Record<ShownYear["status"], (name: string) => string> = {
    active: (name) => `The sections running in ${name}.`,
    upcoming: (name) => `Get the sections of ${name} ready before it starts.`,
    closed: (name) =>
        `The sections ${name} had. A closed year is kept as it was.`,
};

/**
 * The sections of one school year.
 *
 * Setup lets the sections step be skipped, so without this screen a school
 * that skipped it would have no way to ever add one. It opens on the running
 * year; the year picker reaches the upcoming one, to prepare it, and closed
 * ones, to look back.
 */
export default function Sections({
    schoolYear,
    schoolYears,
    gradeLevels,
    sections,
    archivedSections,
    advisers,
    copyOffer,
    sectionsVersion,
    saveUrl,
    logoutUrl,
}: Props) {
    const editable =
        schoolYear !== null &&
        schoolYear.allowsChanges &&
        saveUrl !== null &&
        sectionsVersion !== null;

    return (
        <SchoolShell logoutUrl={logoutUrl}>
            <Head title="Sections" />

            <div className="mx-auto max-w-3xl">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="text-foreground text-xl font-semibold">
                            Sections
                        </h1>
                        <p className="text-muted-foreground mt-1 text-sm">
                            {schoolYear === null
                                ? "The sections of each school year."
                                : descriptions[schoolYear.status](
                                      schoolYear.name,
                                  )}
                        </p>
                    </div>

                    {schoolYear !== null && (
                        <SchoolYearPicker
                            current={schoolYear}
                            years={schoolYears}
                        />
                    )}
                </div>

                <div className="mt-6 space-y-6">
                    {schoolYear === null ? (
                        <Alert tone="info" title="No school year yet">
                            Sections belong to a school year. Once one is set
                            up, this is where you add them.
                        </Alert>
                    ) : editable ? (
                        /* Keyed by year, so switching years never carries edits across. */
                        <YearSectionsEditor
                            key={schoolYear.id}
                            yearName={schoolYear.name}
                            gradeLevels={gradeLevels}
                            sections={sections}
                            advisers={advisers}
                            saveUrl={saveUrl}
                            copyOffer={copyOffer}
                            sectionsVersion={sectionsVersion}
                        />
                    ) : (
                        <ClosedYear
                            name={schoolYear.name}
                            gradeLevels={gradeLevels}
                            sections={sections}
                        />
                    )}

                    {schoolYear !== null && archivedSections.length > 0 && (
                        <section>
                            <h2 className="text-foreground text-base font-semibold">
                                Archived grade levels
                            </h2>
                            <p className="text-muted-foreground mt-1 mb-3 text-sm">
                                These grade levels are archived, so their
                                sections in {schoolYear.name} are kept exactly
                                as they were. Restore a grade level on the Grade
                                levels screen to change its sections again.
                            </p>
                            <ReadOnlySections
                                levels={archivedSections}
                                archived
                            />
                        </section>
                    )}
                </div>
            </div>
        </SchoolShell>
    );
}
