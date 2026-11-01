<?php

namespace App\Fees;

use App\Models\BulkCharge;
use App\Models\FeeItem;
use App\Models\FeeScheduleItem;
use App\Models\FeeSchedulePrice;
use App\Models\PaymentPlan;
use App\Models\StudentCharge;
use App\Models\StudentYear;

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
 * the list of things that can rely on a fee item only grows (the schedule
 * of fees, then the students charged for it or on the plan), and every
 * one of them has to be counted in the same breath as the others, or a
 * removal warns about half of what it is about to disturb.
 *
 * Price lists are counted here, not prices. A school hiding Tuition wants
 * to know it is about to disturb four grade levels, not that it is about to
 * disturb twelve numbers.
 */
class FeeSetupDependants
{
    /**
     * What relies on this fee item, as a label to a count, ready to be read
     * out as "3 grade level price lists".
     *
     * @return array<string, int>
     */
    public function forFeeItem(FeeItem $item): array
    {
        return $this->labelled(
            FeeScheduleItem::query()
                ->where('fee_item_id', $item->id)
                ->distinct()
                ->count('fee_schedule_id'),
            StudentCharge::query()
                ->where('fee_item_id', $item->id)
                ->distinct()
                ->count('student_year_id'),
            // A bulk charge keeps pointing at its fee item after every student's share is gone.
            BulkCharge::query()->where('fee_item_id', $item->id)->count(),
        );
    }

    /**
     * What relies on this payment plan, as a label to a count.
     *
     * @return array<string, int>
     */
    public function forPaymentPlan(PaymentPlan $plan): array
    {
        /*
         * Through the prices, because a plan is relied on by having a
         * price against it. A grade level's list says what it pays for,
         * not how. A student is relied on by being on it, waiting to be
         * enrolled included, since the parent picked it.
         */
        return $this->labelled(
            FeeSchedulePrice::query()
                ->where('fee_schedule_prices.payment_plan_id', $plan->id)
                ->join('fee_schedule_items', 'fee_schedule_items.id', '=', 'fee_schedule_prices.fee_schedule_item_id')
                ->distinct()
                ->count('fee_schedule_items.fee_schedule_id'),
            StudentYear::query()->where('payment_plan_id', $plan->id)->count(),
        );
    }

    /**
     * Whether removing it would disturb anything, which is what decides
     * between hiding it and deleting it.
     *
     * @param  array<string, int>  $dependants
     */
    public function anything(array $dependants): bool
    {
        return array_sum($dependants) > 0;
    }

    /**
     * Counts under the words the screen reads them out with, which puts
     * them together as "3 grade level price lists".
     *
     * Nothing at all for a count of zero: the warning lists what it is
     * about to disturb, and a line saying none of something is noise in a
     * message meant to be read before pressing Remove.
     *
     * @return array<string, int>
     */
    private function labelled(int $schedules, int $students, int $bulkCharges = 0): array
    {
        $said = [];

        if ($schedules > 0) {
            $said['grade level price list'.($schedules === 1 ? '' : 's')] = $schedules;
        }

        if ($students > 0) {
            $said['student'.($students === 1 ? '' : 's')] = $students;
        }

        if ($bulkCharges > 0) {
            $said['bulk charge'.($bulkCharges === 1 ? '' : 's')] = $bulkCharges;
        }

        return $said;
    }
}
