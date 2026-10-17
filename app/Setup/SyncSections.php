<?php

namespace App\Setup;

use App\Models\School;
use App\Models\SchoolYear;
use Illuminate\Support\Facades\DB;

/**
 * Writes a school year's sections, as one picture rather than a row at a
 * time.
 *
 * Used by the Sections step of setup and by the sections screen afterwards —
 * the same job in two places, because a school that skipped the step has to
 * be able to do it later.
 *
 * No adviser is written. No teacher has an account until staff invites exist,
 * so nothing asks for one; the column is there and stays null.
 */
class SyncSections
{
    /**
     * @param  list<array{id: int|null, grade_level_id: int, name: string}>  $sections
     */
    public function sync(School $school, SchoolYear $schoolYear, array $sections): void
    {
        DB::transaction(function () use ($school, $schoolYear, $sections) {
            $kept = [];

            foreach ($sections as $input) {
                /*
                 * Both lookups go through the school, so an id belonging to
                 * another school finds nothing rather than being written to.
                 */
                $gradeLevelId = $school->gradeLevels()->whereKey($input['grade_level_id'])->value('id');

                if ($gradeLevelId === null) {
                    continue;
                }

                $section = $input['id'] === null
                    ? null
                    : $schoolYear->sections()->find($input['id']);

                if ($section === null) {
                    $section = $schoolYear->sections()->create([
                        'school_id' => $school->id,
                        'grade_level_id' => $gradeLevelId,
                        'name' => $input['name'],
                    ]);
                } else {
                    $section->update([
                        'grade_level_id' => $gradeLevelId,
                        'name' => $input['name'],
                    ]);
                }

                $kept[] = $section->id;
            }

            /*
             * Scoped to this school year, so a past year's sections are
             * never touched by an edit to the current one.
             *
             * A section with enrolled students must not be removable. There
             * are no students in the system yet, so there is nothing to
             * check against; the guard belongs here when there is.
             */
            $schoolYear->sections()->whereNotIn('id', $kept)->delete();
        });
    }
}
