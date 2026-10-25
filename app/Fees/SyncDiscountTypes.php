<?php

namespace App\Fees;

use App\Models\School;
use Illuminate\Support\Facades\DB;

/**
 * Writes a school's discounts: the whole list, in the order they apply.
 *
 * Saved whole for the same reason fee groups are. A school has a handful of
 * discounts, they are all on screen together and dragged as a set, and the
 * order they sit in is part of what is being saved.
 *
 * A discount the screen no longer carries is deleted. Settled on SV-012:
 * removing a discount type takes it away from everyone who holds it, the
 * same rule as removing a role. No student can hold one yet, so for now
 * nothing else goes with it; once they can, their rows go too.
 */
class SyncDiscountTypes
{
    /**
     * @param  list<array{id: int|null, name: string, kind: string, amount: int, fee_item_ids: list<int>}>  $discounts
     */
    public function sync(School $school, array $discounts): void
    {
        DB::transaction(function () use ($school, $discounts) {
            $kept = [];

            foreach ($discounts as $position => $input) {
                $attributes = [
                    'name' => trim($input['name']),
                    'kind' => $input['kind'],
                    'amount' => (int) $input['amount'],
                    'position' => $position,
                ];

                /*
                 * Looked up through the school, so an id belonging to
                 * another school finds nothing and becomes a new row here
                 * rather than quietly rewriting somebody else's.
                 */
                $discount = $input['id'] === null ? null : $school->discountTypes()->find($input['id']);

                if ($discount === null) {
                    $discount = $school->discountTypes()->create(['school_id' => $school->id, ...$attributes]);
                } else {
                    $discount->update($attributes);
                }

                $discount->feeItems()->sync(array_map('intval', $input['fee_item_ids']));
                $kept[] = $discount->id;
            }

            $school->discountTypes()->whereNotIn('id', $kept)->delete();
        });
    }
}
