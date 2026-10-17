<?php

namespace App\Setup;

use App\Models\LevelCategory;
use App\Models\School;
use Illuminate\Support\Facades\DB;

/**
 * Writes the Grade levels step: the school's grade level groups, the term set
 * each follows, and the grade levels inside them.
 *
 * The order rows arrive in IS the teaching order — groups lowest to highest,
 * and levels lowest to highest inside each. Nothing else in the system
 * records how grades follow one another, so this is where that gets decided.
 *
 * Matching on id rather than rebuilding keeps a grade level's identity
 * through a rename or a drag, which matters because sections hang off it.
 */
class SyncLevelCategories
{
    /**
     * @param  list<array{id: int|null, name: string, term_set_id: int|null, grade_levels: list<array{id: int|null, name: string}>}>  $categories
     */
    public function sync(School $school, array $categories): void
    {
        DB::transaction(function () use ($school, $categories) {
            $keptCategories = [];
            $keptLevels = [];

            foreach ($categories as $position => $input) {
                $category = $this->upsert($school, $input, $position);
                $keptCategories[] = $category->id;

                foreach ($this->syncGradeLevels($school, $category, $input['grade_levels']) as $id) {
                    $keptLevels[] = $id;
                }
            }

            /*
             * Both deletions wait until every row has been written. Clearing
             * a group's leftovers as it is processed would destroy a grade
             * level dragged into a group further down the list, taking the
             * sections under it with it.
             */
            $school->gradeLevels()->whereNotIn('id', $keptLevels)->delete();

            // Through the model, so anything still under a removed group
            // goes with it.
            $school->levelCategories()->whereNotIn('id', $keptCategories)->get()
                ->each(fn (LevelCategory $category) => $category->delete());
        });
    }

    /**
     * @param  array{id: int|null, name: string, term_set_id: int|null, grade_levels: list<array{id: int|null, name: string}>}  $input
     */
    private function upsert(School $school, array $input, int $position): LevelCategory
    {
        $category = $input['id'] === null
            ? null
            : $school->levelCategories()->find($input['id']);

        /*
         * The term set is looked up through the school too. A group pointing
         * at another school's terms is the one way this screen could leak
         * across schools, so it is refused by finding nothing.
         */
        $termSetId = $input['term_set_id'] === null
            ? null
            : $school->termSets()->whereKey($input['term_set_id'])->value('id');

        $attributes = [
            'name' => $input['name'],
            'term_set_id' => $termSetId,
            'position' => $position,
        ];

        if ($category === null) {
            return $school->levelCategories()->create($attributes + ['school_id' => $school->id]);
        }

        $category->update($attributes);

        return $category;
    }

    /**
     * @param  list<array{id: int|null, name: string}>  $gradeLevels
     * @return list<int> the ids that survived, for the caller to keep
     */
    private function syncGradeLevels(School $school, LevelCategory $category, array $gradeLevels): array
    {
        $kept = [];

        foreach ($gradeLevels as $position => $input) {
            /*
             * Found across the school rather than within the group, so
             * dragging a grade level from one group to another moves the same
             * record — and the sections under it — instead of quietly
             * replacing it with a new one of the same name.
             */
            $level = $input['id'] === null ? null : $school->gradeLevels()->find($input['id']);

            if ($level === null) {
                $level = $category->gradeLevels()->create([
                    'school_id' => $school->id,
                    'name' => $input['name'],
                    'position' => $position,
                ]);
            } else {
                $level->update([
                    'level_category_id' => $category->id,
                    'name' => $input['name'],
                    'position' => $position,
                ]);
            }

            $kept[] = $level->id;
        }

        return $kept;
    }
}
