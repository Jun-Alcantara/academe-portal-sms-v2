<?php

namespace App\GradeLevels;

use App\Models\GradeLevel;
use App\Models\LevelCategory;
use App\Models\School;
use App\SchoolYears\RecordTermSets;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Archives and restores grade levels and groups. Nothing here deletes.
 *
 * Archiving only sets a date. Sections, price lists and past years keep
 * pointing at the row, and its position stays stored, so restoring it is
 * only a matter of clearing that date: it comes back between the neighbours
 * it had. Every save keeps those places right. See KeepArchivedInPlace.
 *
 * A group's date is kept apart from its levels' own dates, so restoring a
 * group brings back exactly the levels archiving it took away, and a level
 * archived on its own before stays archived.
 *
 * The rules for what may not be archived or restored are asked here by the
 * screen too (GradeLevelsProps), so the screen can say so before anyone
 * presses a button. They are kept again here, under the lock, because a
 * request aimed straight at the address has to meet the same rules.
 */
class ArchiveGradeLevels
{
    public function __construct(private readonly RecordTermSets $recorder) {}

    /**
     * @throws ValidationException when the rules refuse it
     */
    public function archiveLevel(School $school, GradeLevel $level): void
    {
        $this->locked($school, function (Collection $groups) use ($level) {
            $this->refuseIf($this->whyLevelCannotBeArchived($groups, $level->id));

            $level->update(['archived_at' => now()]);
        });
    }

    /**
     * @throws ValidationException when the rules refuse it
     */
    public function restoreLevel(School $school, GradeLevel $level): void
    {
        $this->locked($school, function (Collection $groups) use ($level) {
            $this->refuseIf($this->whyLevelCannotBeRestored($groups, $level->id));

            $level->update(['archived_at' => null]);
        });
    }

    /**
     * Archive a group, and with it every level inside that is still in use.
     * Only the group's own date is set.
     *
     * @throws ValidationException when the rules refuse it
     */
    public function archiveGroup(School $school, LevelCategory $group): void
    {
        $this->locked($school, function (Collection $groups) use ($group) {
            $this->refuseIf($this->whyGroupCannotBeArchived($groups, $group->id));

            $group->update(['archived_at' => now()]);
        });
    }

    /**
     * @throws ValidationException when the rules refuse it
     */
    public function restoreGroup(School $school, LevelCategory $group): void
    {
        $this->locked($school, function (Collection $groups) use ($school, $group) {
            $this->refuseIf($this->whyGroupCannotBeRestored($groups, $group->id));

            $group->update(['archived_at' => null]);

            // Back while a year runs, it follows its term set in that year from now on.
            $this->recorder->addMissing($school);
        });
    }

    /**
     * Why a grade level may not be archived, or null when it may.
     *
     * @param  Collection<int, LevelCategory>  $groups  every group as stored, with its levels
     */
    public function whyLevelCannotBeArchived(Collection $groups, int $levelId): ?string
    {
        [$level, $group] = $this->find($groups, $levelId);

        if ($group->archived_at !== null) {
            return "{$group->name} is archived, and {$level->name} with it.";
        }

        if ($level->archived_at !== null) {
            return "{$level->name} is already archived.";
        }

        /*
         * A group in use with nothing in it would be a gap in the order of
         * grades that nobody can teach.
         */
        if ($group->gradeLevels->whereNull('archived_at')->count() === 1) {
            return "{$level->name} is the last grade level in {$group->name}. Archive the group instead.";
        }

        return null;
    }

    /**
     * @param  Collection<int, LevelCategory>  $groups  every group as stored, with its levels
     */
    public function whyLevelCannotBeRestored(Collection $groups, int $levelId): ?string
    {
        [$level, $group] = $this->find($groups, $levelId);

        if ($level->archived_at === null) {
            return $group->archived_at === null
                ? "{$level->name} is already in use."
                : "{$level->name} comes back when {$group->name} is restored.";
        }

        if ($group->archived_at !== null) {
            return "{$level->name} is in {$group->name}, which is archived. Restore {$group->name} first.";
        }

        return null;
    }

    /**
     * @param  Collection<int, LevelCategory>  $groups  every group as stored, with its levels
     */
    public function whyGroupCannotBeArchived(Collection $groups, int $groupId): ?string
    {
        $group = $groups->firstOrFail('id', $groupId);

        if ($group->archived_at !== null) {
            return "{$group->name} is already archived.";
        }

        if ($groups->whereNull('archived_at')->count() === 1) {
            return "{$group->name} is the last group in use. A school needs at least one grade level.";
        }

        return null;
    }

    /**
     * @param  Collection<int, LevelCategory>  $groups  every group as stored, with its levels
     */
    public function whyGroupCannotBeRestored(Collection $groups, int $groupId): ?string
    {
        $group = $groups->firstOrFail('id', $groupId);

        return $group->archived_at === null ? "{$group->name} is already in use." : null;
    }

    /**
     * Run a change under the same school row lock SaveGradeLevels takes, so
     * a save and an archive never interleave, and with the rows as they
     * stand once the lock is held.
     *
     * @param  Closure(Collection<int, LevelCategory>): void  $change
     */
    private function locked(School $school, Closure $change): void
    {
        DB::transaction(function () use ($school, $change) {
            School::query()->whereKey($school->id)->lockForUpdate()->firstOrFail();

            $change($school->levelCategories()->with('gradeLevels')->get());
        });
    }

    /**
     * A level and the group it sits in, from the stored rows.
     *
     * @param  Collection<int, LevelCategory>  $groups
     * @return array{0: GradeLevel, 1: LevelCategory}
     */
    private function find(Collection $groups, int $levelId): array
    {
        $group = $groups->firstOrFail(
            fn (LevelCategory $group) => $group->gradeLevels->contains('id', $levelId),
        );

        return [$group->gradeLevels->firstWhere('id', $levelId), $group];
    }

    /**
     * @throws ValidationException
     */
    private function refuseIf(?string $refusal): void
    {
        if ($refusal !== null) {
            throw ValidationException::withMessages(['archive' => $refusal]);
        }
    }
}
