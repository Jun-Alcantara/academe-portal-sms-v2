<?php

namespace App\Fees;

use App\Models\FeeItem;
use App\Models\PaymentPlan;

/**
 * How much of the school would be disturbed by removing a fee item or a
 * payment plan.
 *
 * Removal is never silent. The school is told what relies on the thing and
 * how many, and that count decides what removal then does: nothing relies on
 * it, so it is deleted for good; something does, so it is hidden instead and
 * everything already pointing at it is left exactly as it was.
 *
 * A class of its own rather than a count inlined in the controller, because
 * the list of things that can rely on a fee item only grows — the schedule
 * of fees next, a student's charges and installments after that — and every
 * one of them has to be counted in the same breath as the others, or a
 * removal warns about half of what it is about to disturb.
 *
 * Today the answer is always zero: there is no schedule of fees and no
 * students table, so nothing in SMS v2 can point at either list yet. The
 * counting lives here so the next ticket adds one query to one method rather
 * than finding every screen that removes something.
 */
class FeeSetupDependants
{
    /**
     * What relies on this fee item, as a label to a count — ready to be read
     * out as "3 grade level price lists".
     *
     * @return array<string, int>
     */
    public function forFeeItem(FeeItem $item): array
    {
        /*
         * The schedule of fees goes here (rows priced for this item), and a
         * student's charges after that. Both wait on tables that do not
         * exist yet.
         */
        return [];
    }

    /**
     * What relies on this payment plan, as a label to a count.
     *
     * @return array<string, int>
     */
    public function forPaymentPlan(PaymentPlan $plan): array
    {
        // Students on this plan go here, once there are students.
        return [];
    }

    /**
     * Whether removing it would disturb anything — which is what decides
     * between hiding it and deleting it.
     *
     * @param  array<string, int>  $dependants
     */
    public function anything(array $dependants): bool
    {
        return array_sum($dependants) > 0;
    }
}
