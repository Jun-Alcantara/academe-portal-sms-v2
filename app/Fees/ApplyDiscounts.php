<?php

namespace App\Fees;

use App\Enums\DiscountKind;
use App\Models\DiscountType;

/**
 * What a family pays for one fee item once its discounts are taken off.
 *
 * THE ONE PLACE THIS SUM IS DONE. The student's bill, the statement of
 * account and the online payment screen all come here; a second copy of the
 * arithmetic anywhere else is a disagreement waiting to happen.
 *
 * The rules, from the decisions document:
 *
 * - Discounts apply in the school's order (DiscountType::position), each on
 *   the price the one above it left. Tuition ₱20,000 with Employee ₱5,000
 *   above Scholar 50%: ₱20,000 − ₱5,000 = ₱15,000, then half off, ₱7,500.
 * - A discount only touches the fee items it names.
 * - The total taken off never exceeds the price. A fixed sum bigger than
 *   what is left takes what is left and no more, so the price stops at zero.
 *
 * A percentage of an odd number of centavos is rounded to the nearest
 * centavo, half up. Everything is whole centavos, never a float.
 */
class ApplyDiscounts
{
    /**
     * @param  int  $feeItemId  the fee item being priced
     * @param  int  $price  its price, in centavos
     * @param  iterable<DiscountType>  $discounts  the discounts the student holds, with feeItems loaded
     * @return array{price: int, net: int, total: int, applied: list<array{discount_type_id: int|null, name: string, amount: int}>}
     */
    public function forFeeItem(int $feeItemId, int $price, iterable $discounts): array
    {
        $remaining = max(0, $price);
        $applied = [];

        foreach ($this->inOrder($discounts) as $discount) {
            if (! $discount->feeItems->contains('id', $feeItemId)) {
                continue;
            }

            $off = min($remaining, $this->amountOff($discount, $remaining));
            $remaining -= $off;

            $applied[] = [
                'discount_type_id' => $discount->id,
                'name' => $discount->name,
                'amount' => $off,
            ];
        }

        return [
            'price' => $price,
            'net' => $remaining,
            'total' => max(0, $price) - $remaining,
            'applied' => $applied,
        ];
    }

    /**
     * What one discount takes off what is left, before the cap.
     */
    private function amountOff(DiscountType $discount, int $remaining): int
    {
        return match ($discount->kind) {
            DiscountKind::Fixed => $discount->amount,
            DiscountKind::Percentage => intdiv($remaining * $discount->amount + 5000, 10000),
        };
    }

    /**
     * The school's order, whatever order they were handed over in.
     *
     * @param  iterable<DiscountType>  $discounts
     * @return list<DiscountType>
     */
    private function inOrder(iterable $discounts): array
    {
        $list = [...$discounts];

        usort($list, fn (DiscountType $a, DiscountType $b) => [$a->position, $a->id] <=> [$b->position, $b->id]);

        return $list;
    }
}
