<?php

namespace Tests\Unit;

use App\Enums\DiscountKind;
use App\Fees\ApplyDiscounts;
use App\Models\DiscountType;
use App\Models\FeeItem;
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The discount sum, on its own. Every screen that shows what a family pays
 * comes through ApplyDiscounts, so the rules are pinned down here.
 */
class ApplyDiscountsTest extends TestCase
{
    private const TUITION = 1;

    private const BOOKS = 2;

    /**
     * A discount type as it would come out of the database.
     *
     * @param  list<int>  $feeItemIds
     */
    private function discount(int $id, int $position, DiscountKind $kind, int $amount, array $feeItemIds = [self::TUITION]): DiscountType
    {
        $discount = (new DiscountType)->forceFill([
            'id' => $id,
            'name' => "Discount {$id}",
            'kind' => $kind,
            'amount' => $amount,
            'position' => $position,
        ]);

        return $discount->setRelation('feeItems', new Collection(array_map(
            fn (int $feeItemId) => (new FeeItem)->forceFill(['id' => $feeItemId]),
            $feeItemIds,
        )));
    }

    #[Test]
    public function the_decisions_documents_worked_example_leaves_7500(): void
    {
        $employee = $this->discount(1, 0, DiscountKind::Fixed, 5_000_00);
        $scholar = $this->discount(2, 1, DiscountKind::Percentage, 50_00);

        $result = (new ApplyDiscounts)->forFeeItem(self::TUITION, 20_000_00, [$employee, $scholar]);

        $this->assertSame(7_500_00, $result['net']);
        $this->assertSame(12_500_00, $result['total']);
        $this->assertSame([5_000_00, 7_500_00], array_column($result['applied'], 'amount'));
    }

    #[Test]
    public function the_schools_order_decides_not_the_order_handed_over(): void
    {
        // Scholar listed first this time: half of 20,000, then 5,000 off.
        $scholar = $this->discount(2, 0, DiscountKind::Percentage, 50_00);
        $employee = $this->discount(1, 1, DiscountKind::Fixed, 5_000_00);

        $result = (new ApplyDiscounts)->forFeeItem(self::TUITION, 20_000_00, [$employee, $scholar]);

        $this->assertSame(5_000_00, $result['net']);
        $this->assertSame([2, 1], array_column($result['applied'], 'discount_type_id'));
    }

    #[Test]
    public function the_total_taken_off_never_exceeds_the_price(): void
    {
        $big = $this->discount(1, 0, DiscountKind::Fixed, 25_000_00);
        $more = $this->discount(2, 1, DiscountKind::Fixed, 1_000_00);

        $result = (new ApplyDiscounts)->forFeeItem(self::TUITION, 20_000_00, [$big, $more]);

        $this->assertSame(0, $result['net']);
        $this->assertSame(20_000_00, $result['total']);
        $this->assertSame([20_000_00, 0], array_column($result['applied'], 'amount'));
    }

    #[Test]
    public function a_hundred_percent_and_more_stops_at_zero(): void
    {
        $all = $this->discount(1, 0, DiscountKind::Percentage, 100_00);

        $result = (new ApplyDiscounts)->forFeeItem(self::TUITION, 3_000_00, [$all]);

        $this->assertSame(0, $result['net']);
    }

    #[Test]
    public function a_discount_on_tuition_only_leaves_other_fee_items_alone(): void
    {
        $scholar = $this->discount(1, 0, DiscountKind::Percentage, 50_00, [self::TUITION]);

        $books = (new ApplyDiscounts)->forFeeItem(self::BOOKS, 3_000_00, [$scholar]);

        $this->assertSame(3_000_00, $books['net']);
        $this->assertSame([], $books['applied']);
    }

    #[Test]
    public function an_odd_centavo_is_rounded_half_up(): void
    {
        // 12.5% of ₱100.01 is 1250.125 centavos.
        $discount = $this->discount(1, 0, DiscountKind::Percentage, 12_50);

        $result = (new ApplyDiscounts)->forFeeItem(self::TUITION, 100_01, [$discount]);

        $this->assertSame(12_50, $result['total']);
        $this->assertSame(87_51, $result['net']);
    }
}
