<?php

namespace App\Fees;

use App\Models\FeeItem;
use App\Models\School;
use Illuminate\Support\Facades\DB;

/**
 * Writes one fee item: its name, its group, whether it is paid up front,
 * and its priced options.
 *
 * One item. SaveFeeItems wraps this for the whole batch a Save sends.
 *
 * Options are written as one picture, because they belong to the item
 * being saved and are all on screen together. An option the screen no
 * longer carries is removed.
 *
 * Nothing here sets a place in the list. Fee items read A to Z inside
 * their group — see the migration that dropped the column.
 */
class SaveFeeItem
{
    /**
     * @param  array{name: string, fee_category_id: int|null, paid_upon_enrollment: bool, options: list<array{id: int|null, name: string, price_centavos: int}>}  $input
     */
    public function save(School $school, ?FeeItem $item, array $input): FeeItem
    {
        return DB::transaction(function () use ($school, $item, $input) {
            $fields = [
                'fee_category_id' => $this->categoryOf($school, $input['fee_category_id']),
                'name' => $input['name'],
                'paid_upon_enrollment' => $input['paid_upon_enrollment'],
            ];

            $item = $item === null
                ? $school->feeItems()->create(['school_id' => $school->id, ...$fields])
                : tap($item)->update($fields);

            $this->syncOptions($school, $item, $input['options']);

            return $item;
        });
    }

    /**
     * The group as an id this school actually owns, or null.
     *
     * Looked up through the school, so an id belonging to somebody else
     * becomes "not grouped" rather than filing this item under a
     * stranger's heading.
     */
    private function categoryOf(School $school, ?int $wanted): ?int
    {
        if ($wanted === null) {
            return null;
        }

        return $school->feeCategories()->whereKey($wanted)->value('id');
    }

    /**
     * @param  list<array{id: int|null, name: string, price_centavos: int}>  $options
     */
    private function syncOptions(School $school, FeeItem $item, array $options): void
    {
        $kept = [];

        foreach ($options as $position => $input) {
            // Found across the school, not within this item, so an option
            // moved from one item to another keeps its identity.
            $option = $input['id'] === null
                ? null
                : $school->feeItemOptions()->find($input['id']);

            if ($option === null) {
                $option = $item->options()->create([
                    'school_id' => $school->id,
                    'name' => $input['name'],
                    'price_centavos' => $input['price_centavos'],
                    'position' => $position,
                ]);
            } else {
                $option->update([
                    'fee_item_id' => $item->id,
                    'name' => $input['name'],
                    'price_centavos' => $input['price_centavos'],
                    'position' => $position,
                ]);
            }

            $kept[] = $option->id;
        }

        $item->options()->whereNotIn('id', $kept)->delete();
    }
}
