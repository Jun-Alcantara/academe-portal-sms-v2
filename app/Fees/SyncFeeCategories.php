<?php

namespace App\Fees;

use App\Models\FeeCategory;
use App\Models\School;
use Illuminate\Support\Facades\DB;

/**
 * Writes how a school groups what it charges for.
 *
 * The whole list at once, unlike fee items. A school has a handful of
 * groups, they are all on screen together, and they are dragged as a set —
 * so the screen is the thing that says what the list is.
 *
 * A group the screen no longer carries is deleted. Nothing outside the fee
 * items screen points at one, so nothing goes with it: the database sets
 * its items' category to null and they move to "Not grouped". The screen
 * has already said how many that will be.
 */
class SyncFeeCategories
{
    /**
     * @param  list<array{id: int|null, name: string}>  $categories
     */
    public function sync(School $school, array $categories): void
    {
        DB::transaction(function () use ($school, $categories) {
            $kept = [];

            foreach ($categories as $position => $input) {
                /*
                 * Looked up through the school, so an id belonging to
                 * another school finds nothing and becomes a new row here
                 * rather than quietly renaming somebody else's.
                 */
                $category = $input['id'] === null
                    ? null
                    : $school->feeCategories()->find($input['id']);

                if ($category === null) {
                    $category = $school->feeCategories()->create([
                        'school_id' => $school->id,
                        'name' => $input['name'],
                        'position' => $position,
                    ]);
                } else {
                    $category->update(['name' => $input['name'], 'position' => $position]);
                }

                $kept[] = $category->id;
            }

            // Through the model, so the foreign key's null-on-delete runs
            // and the items it held become ungrouped rather than vanishing.
            $school->feeCategories()->whereNotIn('id', $kept)->get()
                ->each(fn (FeeCategory $category) => $category->delete());
        });
    }
}
