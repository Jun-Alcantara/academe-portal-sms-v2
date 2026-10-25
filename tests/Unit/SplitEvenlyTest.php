<?php

namespace Tests\Unit;

use App\Fees\SplitEvenly;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Sharing an amount over payments, to the centavo: the same split the
 * admission form shows a family (splitEvenly in priceTable.ts).
 */
class SplitEvenlyTest extends TestCase
{
    #[Test]
    public function the_shares_always_add_up_and_the_odd_centavos_go_first(): void
    {
        $this->assertSame([3_333_34, 3_333_33, 3_333_33], (new SplitEvenly)->shares(10_000_00, 3));
        $this->assertSame([2, 2, 1, 1], (new SplitEvenly)->shares(6, 4));
        $this->assertSame([5_000_00], (new SplitEvenly)->shares(5_000_00, 1));
        $this->assertSame([0, 0], (new SplitEvenly)->shares(0, 2));
    }

    #[Test]
    public function nothing_to_share_over_gives_no_shares(): void
    {
        $this->assertSame([], (new SplitEvenly)->shares(100, 0));
    }
}
