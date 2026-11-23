<?php

namespace App\GradeLevels;

use App\Fees\LevelFees;
use App\Models\GradeLevel;
use App\Models\LevelCategory;
use App\Models\School;
use App\SchoolYears\RecordTermSets;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Writes the Grade levels screen: the groups in use, the term set each
 * follows, and the grade levels inside them, in order.
 *
 * The setup wizard has its own writer, SyncLevelCategories, which removes
 * whatever its picture leaves out. This one cannot remove anything. The
 * screen only ever sees what is in use, so a row missing from its picture
 * means the page is out of date, never that the row should go. Archiving is
 * its own action with its own address.
 *
 * The order rows arrive in is the teaching order, as in the wizard. Archived
 * rows keep their place around it. See KeepArchivedInPlace.
 */
class SaveGradeLevels
{
    public const OUT_OF_DATE = 'This page is out of date. Reload it and make your change again.';

    public function __construct(
        private readonly KeepArchivedInPlace $placer,
        private readonly RecordTermSets $recorder,
        private readonly LevelFees $levelFees,
    ) {}

    /**
     * @param  list<array{id: int|null, name: string, term_set_id: int, grade_levels: list<array{id: int|null, name: string}>}>  $categories
     *
     * @throws ValidationException when the picture no longer matches what is in use
     */
    public function save(School $school, array $categories): void
    {
        DB::transaction(function () use ($school, $categories) {
            /*
             * Every writer of a school's grade levels takes this lock, so an
             * archive landing between the request's check and this write
             * waits, and is then caught by the same check made again here.
             */
            School::query()->whereKey($school->id)->lockForUpdate()->firstOrFail();

            $groups = $this->stored($school);

            if (! $this->coversWhatIsInUse($groups, $categories)) {
                throw ValidationException::withMessages(['categories' => self::OUT_OF_DATE]);
            }

            $this->write($school, $groups, $categories);

            // A group added while a year runs counts for that year from now on.
            $this->recorder->addMissing($school);

            // A grade level added to a group, or moved into one, pays what
            // that whole group pays from now on.
            $this->levelFees->syncSchool($school);
        });
    }

    /**
     * Whether a picture names every group and grade level in use exactly
     * once, and nothing else. New rows, with no id yet, are not counted.
     *
     * Asked by SaveGradeLevelsRequest first, and again inside the save.
     *
     * @param  array<int, mixed>  $categories
     */
    public function isCurrent(School $school, array $categories): bool
    {
        return $this->coversWhatIsInUse($this->stored($school), $categories);
    }

    /**
     * Every group and level as stored, archived ones included, in order.
     *
     * @return Collection<int, LevelCategory>
     */
    private function stored(School $school): Collection
    {
        return $school->levelCategories()->with('gradeLevels')->get();
    }

    /**
     * Compared as sorted lists, so a repeated id makes the lists differ as
     * surely as a missing or unknown one does.
     *
     * @param  Collection<int, LevelCategory>  $groups
     * @param  array<int, mixed>  $categories
     */
    private function coversWhatIsInUse(Collection $groups, array $categories): bool
    {
        $inUse = $groups->whereNull('archived_at');
        $inUseLevels = $inUse->flatMap(fn (LevelCategory $group) => $group->gradeLevels->whereNull('archived_at'));

        $posted = collect($categories);
        $postedLevels = $posted->flatMap(fn ($group) => (array) ($group['grade_levels'] ?? []));

        return $this->sorted($inUse->pluck('id')) === $this->sorted($posted->pluck('id'))
            && $this->sorted($inUseLevels->pluck('id')) === $this->sorted($postedLevels->pluck('id'));
    }

    /**
     * @param  BaseCollection<int, mixed>  $ids
     * @return list<int>
     */
    private function sorted(BaseCollection $ids): array
    {
        return $ids->filter(fn ($id) => $id !== null)->map(fn ($id) => (int) $id)->sort()->values()->all();
    }

    /**
     * @param  Collection<int, LevelCategory>  $groups
     * @param  list<array{id: int|null, name: string, term_set_id: int, grade_levels: list<array{id: int|null, name: string}>}>  $categories
     */
    private function write(School $school, Collection $groups, array $categories): void
    {
        /*
         * Term sets are looked up through the school, as in the wizard, so a
         * group can never be pointed at another school's terms.
         */
        $termSetIds = $this->ids($school->termSets()->pluck('id'));
        $groupsById = $groups->keyBy('id');
        $levelsById = $groups->flatMap(fn (LevelCategory $group) => $group->gradeLevels)->keyBy('id');
        $groupOrder = [];

        foreach ($categories as $input) {
            $termSetId = (int) $input['term_set_id'];
            $attributes = [
                'name' => $input['name'],
                'term_set_id' => in_array($termSetId, $termSetIds, true) ? $termSetId : null,
            ];

            $group = $input['id'] === null
                ? $school->levelCategories()->create($attributes + ['school_id' => $school->id])
                : tap($groupsById->get((int) $input['id']))->update($attributes);

            $groupsById->put($group->id, $group);
            $groupOrder[] = $group->id;
            $levelOrder = [];

            foreach ($input['grade_levels'] as $levelInput) {
                /*
                 * Found across the school rather than within the group, so a
                 * level moved to another group is the same record, and its
                 * sections and price lists go with it.
                 */
                $level = $levelInput['id'] === null
                    ? $group->gradeLevels()->create(['school_id' => $school->id, 'name' => $levelInput['name']])
                    : tap($levelsById->get((int) $levelInput['id']))->update([
                        'level_category_id' => $group->id,
                        'name' => $levelInput['name'],
                    ]);

                $levelsById->put($level->id, $level);
                $levelOrder[] = $level->id;
            }

            // The group's levels as stored, read before this save moved any.
            $stored = $group->wasRecentlyCreated ? new Collection : $group->gradeLevels;

            $this->number($levelsById, $this->placer->place(
                $this->ids($stored->pluck('id')),
                $levelOrder,
                $this->ids($stored->whereNotNull('archived_at')->pluck('id')),
            ));
        }

        /*
         * Archived groups are placed among the others, but the levels inside
         * one are left exactly where they are.
         */
        $this->number($groupsById, $this->placer->place(
            $this->ids($groups->pluck('id')),
            $groupOrder,
            $this->ids($groups->whereNotNull('archived_at')->pluck('id')),
        ));
    }

    /**
     * @param  BaseCollection<int, mixed>  $ids
     * @return list<int>
     */
    private function ids(BaseCollection $ids): array
    {
        return $ids->map(fn ($id) => (int) $id)->values()->all();
    }

    /**
     * Write positions in the order given. Only rows whose position changes
     * are written.
     *
     * @param  BaseCollection<int, GradeLevel|LevelCategory>  $rows  by id
     * @param  list<int>  $order
     */
    private function number(BaseCollection $rows, array $order): void
    {
        foreach ($order as $position => $id) {
            $rows->get($id)->update(['position' => $position]);
        }
    }
}
