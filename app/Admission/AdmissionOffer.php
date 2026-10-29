<?php

namespace App\Admission;

use App\Enums\SchoolYearStatus;
use App\Fees\ScheduleRows;
use App\Models\FeeScheduleItem;
use App\Models\GradeLevel;
use App\Models\PaymentPlan;
use App\Models\PlanPayment;
use App\Models\School;
use App\Models\SchoolYear;
use Illuminate\Support\Collection;

/**
 * What a parent can apply for right now: the years taking applications,
 * and in each, the levels, grade levels and payment plans on offer.
 *
 * The same answer serves the page and the server's check of what was sent,
 * so the form can never offer something a submit would refuse, or the other
 * way round. Only complete choices are offered; see PaymentStructure.
 */
class AdmissionOffer
{
    public function __construct(
        private readonly PaymentStructure $structure,
        private readonly ScheduleRows $rows,
    ) {}

    /**
     * The years taking applications, running year first.
     *
     * @return Collection<int, SchoolYear>
     */
    public function years(School $school): Collection
    {
        return $school->schoolYears()->takingApplications()->orderBy('starts_on')->get();
    }

    /**
     * Each grade level on offer in a year, keyed by its id, with the ids of
     * its complete plans.
     *
     * @return array<int, array{level: GradeLevel, planIds: list<int>}>
     */
    public function gradeLevels(School $school, SchoolYear $schoolYear): array
    {
        $offered = [];

        foreach ($this->structure->offered($school, $schoolYear) as $offer) {
            $offered[$offer['level']->id] = [
                'level' => $offer['level'],
                'planIds' => $offer['plans']->pluck('id')->map(fn ($id) => (int) $id)->all(),
            ];
        }

        return $offered;
    }

    /**
     * The things that come in sizes on a grade level's price list this
     * year, by fee item id, each with its name and its sizes in the
     * school's order. What the parent must pick a size of before choosing
     * a plan, and what the server checks the picks against.
     *
     * @return array<int, array{name: string, optionIds: list<int>}>
     */
    public function sizes(SchoolYear $year, int $gradeLevelId): array
    {
        $rows = FeeScheduleItem::query()
            ->whereNotNull('fee_item_option_id')
            ->whereHas('schedule', fn ($query) => $query
                ->where('school_year_id', $year->id)
                ->where('grade_level_id', $gradeLevelId))
            ->with(['feeItem', 'feeItemOption'])
            ->get()
            ->sortBy(fn (FeeScheduleItem $row) => $row->feeItemOption->position);

        $sizes = [];

        foreach ($rows as $row) {
            $sizes[$row->fee_item_id]['name'] = $row->feeItem->name;
            $sizes[$row->fee_item_id]['optionIds'][] = (int) $row->fee_item_option_id;
        }

        return $sizes;
    }

    /**
     * Everything the public form draws for one school: each open year with
     * its levels and grade levels, and, when parents pick the plan, the
     * plans and prices to pick from.
     *
     * @return list<array<string, mixed>>
     */
    public function forPage(School $school): array
    {
        $withPrices = $school->admission_parents_pick_plan;

        return $this->years($school)
            ->map(fn (SchoolYear $year) => $this->yearForPage($school, $year, $withPrices))
            ->values()
            ->all();
    }

    /**
     * What the form draws for an application sent back for changes: only
     * its own year, whether or not that year is still taking applications,
     * since the school asked for the change. So the year cannot be switched.
     *
     * @return list<array<string, mixed>>
     */
    public function forUpdate(School $school, SchoolYear $year): array
    {
        return [$this->yearForPage($school, $year, $school->admission_parents_pick_plan)];
    }

    /**
     * What a draft's preview draws: the years taking applications, or,
     * while none is, every year not closed, so there is still something to
     * look at.
     *
     * @return list<array<string, mixed>>
     */
    public function forPreview(School $school): array
    {
        $years = $this->years($school);

        if ($years->isEmpty()) {
            $years = $school->schoolYears()->where('status', '!=', SchoolYearStatus::Closed)->orderBy('starts_on')->get();
        }

        return $years
            ->map(fn (SchoolYear $year) => $this->yearForPage($school, $year, $school->admission_parents_pick_plan))
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function yearForPage(School $school, SchoolYear $year, bool $withPrices): array
    {
        $offered = $this->gradeLevels($school, $year);
        $levels = collect($offered)->pluck('level');

        $page = [
            'id' => $year->id,
            'name' => $year->name,
            // Said in words a parent uses: "this school year" or "next".
            'when' => $year->status === SchoolYearStatus::Active ? 'current' : 'upcoming',
            'levels' => $levels
                ->groupBy('level_category_id')
                ->map(fn (Collection $grades) => [
                    'id' => $grades->first()->levelCategory->id,
                    'name' => $grades->first()->levelCategory->name,
                    'gradeLevels' => $grades
                        ->map(fn (GradeLevel $level) => [
                            'id' => $level->id,
                            'name' => $level->name,
                            'planIds' => $offered[$level->id]['planIds'],
                        ])
                        ->values(),
                ])
                ->values(),
            'plans' => [],
            'fees' => (object) [],
        ];

        if ($withPrices) {
            $page['plans'] = $this->plans($school, $year);
            $page['fees'] = (object) $this->fees($year, array_keys($offered));
        }

        return $page;
    }

    /**
     * Every plan still offered, with its payments and their due dates.
     * Which of them a grade level may use is on the grade level.
     *
     * @return list<array<string, mixed>>
     */
    private function plans(School $school, SchoolYear $year): array
    {
        $dueDates = $year->planPayments()->get()
            ->mapWithKeys(fn ($row) => [$row->plan_payment_id => $row->due_on->toDateString()]);

        return $school->paymentPlans()->inUse()->with('payments')->get()
            ->map(fn (PaymentPlan $plan) => [
                'id' => $plan->id,
                'name' => $plan->name,
                'payments' => $plan->payments
                    ->map(fn (PlanPayment $payment) => [
                        'id' => $payment->id,
                        'name' => $payment->name,
                        'dueOn' => $dueDates->get($payment->id),
                    ])
                    ->values(),
            ])
            ->values()
            ->all();
    }

    /**
     * Each offered grade level's price list, in the shape the price cards
     * read: its rows, then what each row costs on each plan.
     *
     * @param  list<int>  $gradeLevelIds
     * @return array<int, array{rows: list<array<string, mixed>>, prices: array<string, array<int, int>>}>
     */
    private function fees(SchoolYear $year, array $gradeLevelIds): array
    {
        $fees = [];

        $schedules = $year->feeSchedules()
            ->whereIn('grade_level_id', $gradeLevelIds)
            ->with(['items.prices', 'items.feeItem', 'items.feeItemOption'])
            ->get();

        foreach ($schedules as $schedule) {
            // A to Z by fee item, sizes in the order the school wrote them, as the schedule of fees lists them.
            $items = $schedule->items->sortBy(fn (FeeScheduleItem $item) => [
                $item->feeItem->name,
                $item->feeItemOption?->position ?? 0,
            ]);

            $rows = [];
            $prices = [];

            foreach ($items as $item) {
                /* @var FeeScheduleItem $item */
                $key = $this->rows->key($item->fee_item_id, $item->fee_item_option_id);

                $rows[] = [
                    'key' => $key,
                    'label' => $item->feeItem->name,
                    'option' => $item->feeItemOption?->name,
                    'optionId' => $item->fee_item_option_id,
                    'groupKey' => (string) $item->fee_item_id,
                    'splitAcrossPayments' => ! $item->paid_upon_enrollment,
                ];

                $prices[$key] = $item->prices
                    ->mapWithKeys(fn ($price) => [$price->payment_plan_id => $price->price_centavos])
                    ->all();
            }

            $fees[$schedule->grade_level_id] = ['rows' => $rows, 'prices' => $prices];
        }

        return $fees;
    }
}
