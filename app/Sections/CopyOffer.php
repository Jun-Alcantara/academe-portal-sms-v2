<?php

namespace App\Sections;

use App\Enums\SchoolYearStatus;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\Section;

/**
 * The offer to start an empty upcoming year from the sections of the year
 * that is running.
 *
 * It is only an offer. The screen fills its editor with these rows, all
 * ticked, and whatever stays ticked is saved through the ordinary save into
 * the upcoming year. Nothing is written here, and the running year is never
 * touched, because the save only ever writes to the year it is given.
 */
class CopyOffer
{
    /**
     * The running year's sections to offer, or null when there is no offer.
     *
     * There is one whenever the shown year is upcoming and has no sections at
     * all, and the running year has some under grade levels in use. A section
     * under an archived level is left out, because nothing new may be made
     * there. An adviser who has been deactivated since is left off the row,
     * so the copied section saves with nobody advising it. Seats carry over
     * as they are.
     *
     * @return array{fromYearName: string, sections: list<array{grade_level_id: int, name: string, adviser: array{id: int, name: string, deactivated: bool}|null, seats: int|null}>}|null
     */
    public static function for(School $school, ?SchoolYear $shown): ?array
    {
        if ($shown === null || $shown->status !== SchoolYearStatus::Upcoming || $shown->sections()->exists()) {
            return null;
        }

        $running = $school->activeSchoolYear;

        if ($running === null) {
            return null;
        }

        $offered = collect(AdviserOptions::for($school))->pluck('id')->all();

        $sections = $running->sections()
            ->whereHas('gradeLevel', fn ($levels) => $levels->inUse())
            ->with('adviser')
            ->orderBy('id')
            ->get()
            ->map(fn (Section $section) => [
                'grade_level_id' => $section->grade_level_id,
                'name' => $section->name,
                'adviser' => in_array($section->adviser_id, $offered, true)
                    ? AdviserOptions::describe($section->adviser)
                    : null,
                'seats' => $section->seats,
            ])
            ->values()
            ->all();

        if ($sections === []) {
            return null;
        }

        return ['fromYearName' => $running->name, 'sections' => $sections];
    }
}
