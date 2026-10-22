<?php

namespace App\GradeLevels;

use App\Enums\SchoolYearStatus;
use App\Models\GradeLevel;
use App\Models\LevelCategory;
use App\Models\School;
use App\Models\TermSet;

/**
 * What the Grade levels screen draws: the groups in use, in order, each with
 * its term set and its grade levels, and apart from them, what is archived.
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
        // Every group and level, archived ones included, read once.
        $stored = $school->levelCategories()->with('gradeLevels')->get();
        $groups = $stored->whereNull('archived_at')->values();
        $inUse = fn (LevelCategory $group) => $group->gradeLevels->whereNull('archived_at')->values();

        $running = $school->activeSchoolYear()->first();
        $upcoming = $school->schoolYears()->where('status', SchoolYearStatus::Upcoming)->first();

        /*
         * The term set each group started the running year on. A change made
         * here only reaches years that have not started, so the screen can
         * say what the running year keeps.
         */
        $runningTermSets = $running?->levelCategoryTermSets()->pluck('term_set_id', 'level_category_id');

        /*
         * Sent with the rows rather than fetched when Archive is pressed, so
         * the confirm can say what stays attached, or why archiving is not
         * allowed, the moment it opens.
         */
        $attached = AttachedRecords::in(array_values(array_filter([$running, $upcoming])));
        $rules = app(ArchiveGradeLevels::class);

        /*
         * Numbered across every group, 1 to n, so the whole order of grades
         * stays readable while only one group is open at a time.
         */
        $inOrder = $groups->flatMap($inUse)->values();
        $numbers = $inOrder->pluck('id')->flip()->map(fn (int $index) => $index + 1);

        return [
            'categories' => $groups->map(function (LevelCategory $group) use ($inUse, $runningTermSets, $attached, $rules, $stored, $upcoming, $numbers) {
                $levels = $inUse($group);
                $levelIds = $levels->pluck('id')->all();

                /*
                 * A level archived on its own still has its sections and
                 * price lists, and a year that holds them still asks for the
                 * group's terms. So the group's own count takes every level.
                 */
                $storedLevelIds = $group->gradeLevels->pluck('id')->all();

                return [
                    'id' => $group->id,
                    'name' => $group->name,
                    'term_set_id' => $group->term_set_id,
                    'running_term_set_id' => $runningTermSets?->get($group->id),
                    'archive_url' => route('school.grade_levels.groups.archive', $group),
                    'archive_refusal' => $rules->whyGroupCannotBeArchived($stored, $group->id),
                    'attached' => $attached->describe($storedLevelIds),
                    // Archived anyway, the group's terms are still asked for there.
                    'upcoming_keeps_terms' => $upcoming !== null && $attached->anyIn($upcoming, $storedLevelIds),
                    'grade_levels' => $levels->map(fn (GradeLevel $level) => [
                        'id' => $level->id,
                        'name' => $level->name,
                        'number' => $numbers->get($level->id),
                        'archive_url' => route('school.grade_levels.levels.archive', $level),
                        'archive_refusal' => $rules->whyLevelCannotBeArchived($stored, $level->id),
                        'attached' => $attached->describe([$level->id]),
                    ])->all(),
                ];
            }),

            /*
             * Each archived group with the levels that come back with it.
             * A level archived on its own before is not one of them: it is
             * listed below, and stays archived until restored by itself.
             */
            'archivedGroups' => $stored->whereNotNull('archived_at')
                ->map(fn (LevelCategory $group) => [
                    'id' => $group->id,
                    'name' => $group->name,
                    'grade_levels' => $inUse($group)->pluck('name')->all(),
                    'restore_url' => route('school.grade_levels.groups.restore', $group),
                ])->values(),

            'archivedLevels' => $stored
                ->flatMap(fn (LevelCategory $group) => $group->gradeLevels->whereNotNull('archived_at')
                    ->map(fn (GradeLevel $level) => [
                        'id' => $level->id,
                        'name' => $level->name,
                        'group_name' => $group->name,
                        'restore_url' => route('school.grade_levels.levels.restore', $level),
                        'restore_refusal' => $rules->whyLevelCannotBeRestored($stored, $level->id),
                    ]))
                ->values(),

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
