<?php

namespace App\Fees;

use App\Models\School;
use Illuminate\Support\Facades\DB;

/**
 * Writes every fee item the screen has changed, in one go.
 *
 * Only the changed ones. A school's fee items run to hundreds and the
 * screen searches through them, so sending the whole list back would mean
 * rewriting rows nobody has looked at, let alone touched. What arrives here
 * is what the person actually edited, which is also what the Save button
 * counted out loud before they pressed it.
 *
 * All of it or none of it: one refused name must not leave half the changes
 * written and the other half lost.
 */
class SaveFeeItems
{
    public function __construct(private readonly SaveFeeItem $saver) {}

    /**
     * @param  list<array{id: int|null, name: string, fee_category_id: int|null, base_price_centavos?: int|null, options: list<array{id: int|null, name: string, price_centavos: int}>}>  $items
     * @return array{added: int, updated: int} what the school can be told it did
     */
    public function save(School $school, array $items): array
    {
        return DB::transaction(function () use ($school, $items) {
            $added = 0;
            $updated = 0;

            foreach ($items as $input) {
                /*
                 * Looked up through the school, so an id belonging to
                 * another school finds nothing and becomes a new row here
                 * rather than quietly editing somebody else's.
                 */
                $existing = $input['id'] === null ? null : $school->feeItems()->find($input['id']);

                $this->saver->save($school, $existing, $input);

                $existing === null ? $added++ : $updated++;
            }

            return ['added' => $added, 'updated' => $updated];
        });
    }
}
