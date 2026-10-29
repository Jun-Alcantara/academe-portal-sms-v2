<?php

namespace App\Fees;

use App\Enrollment\StudentDiscounts;
use App\Models\School;
use App\Models\User;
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
 * same rule as removing a role. Students in a year still open have it
 * removed, by whoever saved, and their other discounts worked out again;
 * a closed year's bills keep it, under the name it had.
 *
 * A student who has already paid on a fee the discount lowers keeps it
 * (SV-042), so a type such a student holds is hidden instead of deleted.
 */
class SyncDiscountTypes
{
    public function __construct(private readonly StudentDiscounts $students) {}

    /**
     * @param  list<array{id: int|null, name: string, kind: string, amount: int, fee_item_ids: list<int>}>  $discounts
     */
    public function sync(School $school, array $discounts, ?User $staff = null): void
    {
        DB::transaction(function () use ($school, $discounts, $staff) {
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

            $removed = $school->discountTypes()->whereNotIn('id', $kept)->pluck('id')->all();

            $stillHeld = $this->students->withdraw($removed, $staff);

            // Kept by a student who has paid on what it lowers: no longer offered, still worked out for them.
            $school->discountTypes()->whereKey($stillHeld)->update(['hidden_at' => now()]);
            $school->discountTypes()->whereKey(array_diff($removed, $stillHeld))->delete();
        });
    }
}
