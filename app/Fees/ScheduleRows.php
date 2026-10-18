<?php

namespace App\Fees;

use App\Models\FeeItem;
use App\Models\FeeItemOption;
use App\Models\School;
use Illuminate\Support\Collection;

/**
 * Everything a grade level could be made to pay for — the list the Add
 * button chooses from.
 *
 * Not simply the fee items. A fee item that has priced choices — Uniform:
 * Small, Medium, Large — already costs three different amounts before a
 * grade level is involved, and a student taking a Medium is charged the
 * Medium price. So it joins a grade level as a row per option, and each
 * row opens carrying the price the fee items screen gave it.
 *
 * A fee item with no options has nothing but a name until a grade level
 * prices it, so it is the one row.
 *
 * One class rather than a map inside the controller, because the saver
 * has to agree with the screen about exactly which rows can exist. A row
 * that is not on this list is a row nobody could have added.
 */
class ScheduleRows
{
    /**
     * Everything addable, in the order the screen offers it: A to Z by fee
     * item, options in the order the school wrote them.
     *
     * @return list<array{
     *     key: string,
     *     feeItemId: int,
     *     feeItemOptionId: int|null,
     *     name: string,
     *     optionName: string|null,
     *     categoryId: int|null,
     *     paidUponEnrollment: bool,
     *     suggestedCentavos: int|null,
     * }>
     */
    public function forSchool(School $school): array
    {
        return $this->items($school)
            ->flatMap(fn (FeeItem $item) => $item->options->isEmpty()
                ? [$this->rowForItem($item)]
                : $item->options->map(fn (FeeItemOption $option) => $this->rowForOption($item, $option)))
            ->values()
            ->all();
    }

    /**
     * The rows a save is allowed to be about, as a set that can be asked
     * once rather than a query per row.
     *
     * @return array<string, true> keyed by {@see self::key()}
     */
    public function allowedKeys(School $school): array
    {
        $allowed = [];

        foreach ($this->forSchool($school) as $row) {
            $allowed[$row['key']] = true;
        }

        return $allowed;
    }

    /** How one row is named on the wire and in the screen's bookkeeping. */
    public function key(int $feeItemId, ?int $feeItemOptionId): string
    {
        return $feeItemId.':'.($feeItemOptionId ?? '');
    }

    /**
     * The items worth offering: everything the school has not hidden.
     *
     * A hidden item stays on whatever grade level lists already carry it —
     * that is what hiding is for — but is never offered to a new one.
     *
     * @return Collection<int, FeeItem>
     */
    private function items(School $school): Collection
    {
        return $school->feeItems()->inUse()->with('options')->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function rowForItem(FeeItem $item): array
    {
        return [
            'key' => $this->key($item->id, null),
            'feeItemId' => $item->id,
            'feeItemOptionId' => null,
            'name' => $item->name,
            'optionName' => null,
            'categoryId' => $item->fee_category_id,
            'paidUponEnrollment' => $item->paid_upon_enrollment,
            // Nothing to suggest: an item with no options carries no price
            // anywhere until a grade level gives it one.
            'suggestedCentavos' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function rowForOption(FeeItem $item, FeeItemOption $option): array
    {
        return [
            'key' => $this->key($item->id, $option->id),
            'feeItemId' => $item->id,
            'feeItemOptionId' => $option->id,
            'name' => $item->name,
            'optionName' => $option->name,
            'categoryId' => $item->fee_category_id,
            'paidUponEnrollment' => $item->paid_upon_enrollment,
            /*
             * What the fee items screen says this option costs. The row
             * opens with it already in every column, so adding a Uniform
             * is one click rather than three numbers — and the school
             * edits from there.
             */
            'suggestedCentavos' => $option->price_centavos,
        ];
    }
}
