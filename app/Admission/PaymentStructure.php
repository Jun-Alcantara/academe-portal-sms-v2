<?php

namespace App\Admission;

use App\Models\FeeSchedulePrice;
use App\Models\GradeLevel;
use App\Models\PaymentPlan;
use App\Models\PlanPayment;
use App\Models\School;
use App\Models\SchoolYear;
use Illuminate\Support\Collection;

/**
 * Whether a school year's prices and due dates are complete enough to take
 * applications, and which choices a parent may be offered.
 *
 * Read from saved data only. The schedule of fees and payment plans screens
 * have their own versions that count unsaved drafts; those are for the
 * screen, and this is the one that decides.
 *
 * Two questions, from one reading, and a summary of both for the School
 * Admin's Getting started list (progress()):
 * - What is missing (missing()). Opening admission is refused while
 *   anything is, and an open year shows the same list as a warning.
 * - What a parent may pick (offered()). A payment plan is complete for a
 *   grade level when the school still offers it, every one of its
 *   payments has a due date in the year, and the grade level has a price
 *   on it. A grade level is offered when it has at least one complete
 *   plan. Anything else is left off the form, whether or not admission is
 *   already open.
 */
class PaymentStructure
{
    /**
     * @return list<array{message: string, url: string}>
     */
    public function missing(School $school, SchoolYear $schoolYear): array
    {
        $reading = $this->read($school, $schoolYear);
        $missing = [];

        $complete = $this->completePlans($reading);

        foreach ($reading['gradeLevels'] as $level) {
            $priced = $reading['pricedPlans'][$level->id] ?? [];

            if ($priced === []) {
                $missing[] = [
                    'message' => "{$level->name} has no prices yet.",
                    'url' => route('school.fees.schedule', ['year' => $schoolYear->id]),
                ];
            } elseif ($complete->every(fn (PaymentPlan $plan) => ! isset($priced[$plan->id]))) {
                // Priced, but only on plans that are not complete, so it is left off the form.
                $missing[] = [
                    'message' => "{$level->name} is not offered until one of its payment plans is complete.",
                    'url' => route('school.fees.schedule', ['year' => $schoolYear->id]),
                ];
            }
        }

        foreach ($reading['plans'] as $plan) {
            if ($plan->payments->isEmpty()) {
                $missing[] = [
                    'message' => "{$plan->name} has no payments yet.",
                    'url' => route('school.fees.plans'),
                ];

                continue;
            }

            // One line per plan, however many of its payments lack a date.
            $undated = $plan->payments
                ->reject(fn (PlanPayment $payment) => isset($reading['dated'][$payment->id]))
                ->pluck('name');

            if ($undated->isNotEmpty()) {
                $missing[] = [
                    'message' => $undated->count() === 1
                        ? "{$plan->name}: {$undated->first()} has no due date."
                        : "{$plan->name}: {$undated->join(', ', ' and ')} have no due dates.",
                    'url' => route('school.fees.plans', ['year' => $schoolYear->id]),
                ];
            }
        }

        if ($reading['gradeLevels']->isEmpty()) {
            $missing[] = [
                'message' => 'There are no grade levels in use.',
                'url' => route('school.grade_levels'),
            ];
        }

        if ($reading['plans']->isEmpty()) {
            $missing[] = [
                'message' => 'There are no payment plans yet.',
                'url' => route('school.fees.plans'),
            ];
        }

        return $missing;
    }

    /**
     * Each grade level a parent may apply for, with the plans complete for
     * it, in teaching order. A grade level with no complete plan is left
     * out altogether.
     *
     * @return Collection<int, array{level: GradeLevel, plans: Collection<int, PaymentPlan>}>
     */
    public function offered(School $school, SchoolYear $schoolYear): Collection
    {
        $reading = $this->read($school, $schoolYear);

        $complete = $this->completePlans($reading);

        return $reading['gradeLevels']
            ->map(fn (GradeLevel $level) => [
                'level' => $level,
                'plans' => $complete
                    ->filter(fn (PaymentPlan $plan) => isset($reading['pricedPlans'][$level->id][$plan->id]))
                    ->values(),
            ])
            ->filter(fn (array $offer) => $offer['plans']->isNotEmpty())
            ->values();
    }

    /**
     * How far the year's payment plans and price lists have got, for the
     * School Admin's Getting started list. Answered from the same reading
     * as the two questions above, so the list never calls finished what
     * admission would call missing.
     *
     * - plansDated: at least one plan is still offered, and every one of
     *   them has payments, each with a due date in the year.
     * - everyLevelPriced: at least one grade level is in use, and every one
     *   has a price in the year on a plan still offered. Prices, not rows:
     *   a grade level's list can still be there with every price cleared.
     *
     * @return array{plansDated: bool, everyLevelPriced: bool}
     */
    public function progress(School $school, SchoolYear $schoolYear): array
    {
        $reading = $this->read($school, $schoolYear);

        return [
            'plansDated' => $reading['plans']->isNotEmpty()
                && $this->completePlans($reading)->count() === $reading['plans']->count(),
            'everyLevelPriced' => $reading['gradeLevels']->isNotEmpty()
                && $reading['gradeLevels']->every(fn (GradeLevel $level) => isset($reading['pricedPlans'][$level->id])),
        ];
    }

    /**
     * The plans still offered whose every payment has a due date this year.
     *
     * @param  array{plans: Collection<int, PaymentPlan>, dated: array<int, true>}  $reading
     * @return Collection<int, PaymentPlan>
     */
    private function completePlans(array $reading): Collection
    {
        return $reading['plans']->filter(fn (PaymentPlan $plan) => $plan->payments->isNotEmpty()
            && $plan->payments->every(fn (PlanPayment $payment) => isset($reading['dated'][$payment->id])));
    }

    /**
     * Everything the questions are answered from, in four queries.
     *
     * @return array{
     *     gradeLevels: Collection<int, GradeLevel>,
     *     plans: Collection<int, PaymentPlan>,
     *     dated: array<int, true>,
     *     pricedPlans: array<int, array<int, true>>,
     * }
     */
    private function read(School $school, SchoolYear $schoolYear): array
    {
        $dated = [];

        foreach ($schoolYear->planPayments()->pluck('plan_payment_id') as $paymentId) {
            $dated[$paymentId] = true;
        }

        /*
         * Which plans each grade level has at least one price on this
         * year. Through the school, so another school's prices are never
         * counted.
         */
        $pricedPlans = [];
        $plans = $school->paymentPlans()->inUse()->with('payments')->get();

        $pairs = $school->feeSchedulePrices()
            ->join('fee_schedule_items', 'fee_schedule_items.id', '=', 'fee_schedule_prices.fee_schedule_item_id')
            ->join('fee_schedules', 'fee_schedules.id', '=', 'fee_schedule_items.fee_schedule_id')
            ->where('fee_schedules.school_year_id', $schoolYear->id)
            // A price on a hidden plan is one no parent can choose, so it does not count.
            ->whereIn('fee_schedule_prices.payment_plan_id', $plans->modelKeys())
            ->distinct()
            ->get(['fee_schedules.grade_level_id', 'fee_schedule_prices.payment_plan_id']);

        foreach ($pairs as $pair) {
            /* @var FeeSchedulePrice $pair */
            $pricedPlans[$pair->grade_level_id][$pair->payment_plan_id] = true;
        }

        return [
            'gradeLevels' => $school->gradeLevels()->inUse()->inTeachingOrder()->with('levelCategory')->get(),
            'plans' => $plans,
            'dated' => $dated,
            'pricedPlans' => $pricedPlans,
        ];
    }
}
