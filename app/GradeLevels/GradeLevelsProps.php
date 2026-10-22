<?php

namespace App\GradeLevels;

use App\Enums\SchoolYearStatus;
use App\Models\GradeLevel;
use App\Models\LevelCategory;
use App\Models\School;
use App\Models\TermSet;

/**
 * What the Grade levels screen draws: the groups in use, in order, each with
 * its term set and its grade levels.
 *
 * Built in one place so the screen and the save cannot disagree about what
 * "in use" means. The save refuses any picture that does not name exactly
 * these rows. See SaveGradeLevels.
 */
class GradeLevelsProps
{
    /**
     * @return array<string, mixed>
     */
    public static function for(School $school): array
    {
        $groups = $school->levelCategories()
            ->inUse()
            ->with(['gradeLevels' => fn ($levels) => $levels->whereNull('archived_at')])
            ->get();

        $running = $school->activeSchoolYear()->first();
        $upcoming = $school->schoolYears()->where('status', SchoolYearStatus::Upcoming)->first();

        /*
         * The term set each group started the running year on. A change made
         * here only reaches years that have not started, so the screen can
         * say what the running year keeps.
         */
        $runningTermSets = $running?->levelCategoryTermSets()->pluck('term_set_id', 'level_category_id');

        /*
         * Numbered across every group, 1 to n, so the whole order of grades
         * stays readable while only one group is open at a time.
         */
        $inOrder = $groups->flatMap(fn (LevelCategory $group) => $group->gradeLevels)->values();
        $numbers = $inOrder->pluck('id')->flip()->map(fn (int $index) => $index + 1);

        return [
            'categories' => $groups->map(fn (LevelCategory $group) => [
                'id' => $group->id,
                'name' => $group->name,
                'term_set_id' => $group->term_set_id,
                'running_term_set_id' => $runningTermSets?->get($group->id),
                'grade_levels' => $group->gradeLevels->map(fn (GradeLevel $level) => [
                    'id' => $level->id,
                    'name' => $level->name,
                    'number' => $numbers->get($level->id),
                ])->all(),
            ]),

            'termSets' => $school->termSets()->get()
                ->map(fn (TermSet $termSet) => [
                    'id' => $termSet->id,
                    'name' => $termSet->name,
                ]),

            /*
             * Where students graduate: the last level in use. Worked out from
             * the list above rather than by asking each level, which would
             * read the whole order once per row.
             */
            'graduatingGrade' => $inOrder->last()?->name,

            'runningYearName' => $running?->name,
            'upcomingYearName' => $upcoming?->name,

            'submitUrl' => route('school.grade_levels.save'),
            'logoutUrl' => route('school.logout'),
        ];
    }
}
