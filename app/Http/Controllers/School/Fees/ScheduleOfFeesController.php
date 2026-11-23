<?php

namespace App\Http\Controllers\School\Fees;

use App\Fees\CopyPricesFromPreviousYear;
use App\Fees\SaveScheduleOfFees;
use App\Fees\ScheduleRows;
use App\Http\Controllers\Controller;
use App\Http\Requests\School\Fees\SaveScheduleOfFeesRequest;
use App\Models\FeeCategory;
use App\Models\FeeSchedule;
use App\Models\GradeLevel;
use App\Models\LevelCategory;
use App\Models\LevelFeeSchedule;
use App\Models\PaymentPlan;
use App\Models\PlanPayment;
use App\Models\School;
use App\Models\SchoolYear;
use App\Tenancy\CurrentSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * What each grade level pays for, and how much, in one school year: the
 * schedule of fees.
 *
 * A table per grade level, and the school builds each one: it adds the
 * things that grade level actually pays for, so Nursery has no PE Uniform
 * row rather than an empty one. Then a column for every way of paying,
 * and every price typed, because cash costing less than monthly is a thing
 * schools do, and nothing here works one price out from another.
 *
 * Every grade level of the year is sent at once rather than a page at a
 * time. It is some hundreds of numbers, which is a small payload, and it
 * is what lets the school move between Grade 1 and Grade 10 comparing
 * them without a round trip each way, and what lets one Save write the
 * lot.
 */
class ScheduleOfFeesController extends Controller
{
    public function __construct(
        private readonly ScheduleRows $rows,
        private readonly SaveScheduleOfFees $saver,
        private readonly CopyPricesFromPreviousYear $copier,
    ) {}

    public function index(Request $request): Response
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $schoolYear = $this->shownYear($school, $request->integer('year'));

        /*
         * Keyed by plan payment id, so a payment's date can be asked for
         * without walking a list to find it. The same shape the due
         * dates screen builds, for the same reason.
         */
        $dueDates = $schoolYear === null ? collect() : $schoolYear->planPayments()
            ->get()
            ->mapWithKeys(fn ($row) => [$row->plan_payment_id => $row->due_on->toDateString()]);

        return Inertia::render('School/Fees/Schedule', [
            'gradeLevels' => $this->gradeLevelsFor($school, $schoolYear),

            /*
             * The education levels, such as Elementary, that have a grade
             * level in use. Each has a list of its own that every grade
             * level under it pays; see LevelFees.
             */
            'educationLevels' => $school->levelCategories()->inUse()
                ->whereHas('gradeLevels', fn (Builder $levels) => $levels->inUse())
                ->orderBy('position')
                ->get()
                ->map(fn (LevelCategory $category) => ['id' => $category->id, 'name' => $category->name])
                ->values(),

            // Everything a grade level could be made to pay for, which
            // is what the Add button chooses from. A fee item with priced
            // choices appears once per choice; see ScheduleRows.
            'addable' => $this->rows->forSchool($school),

            /*
             * Each plan's payments come with it, and when each one falls
             * due in the year on screen. The table needs only how many
             * there are, to say what one payment works out at; the
             * preview lays out the whole schedule, date by date.
             *
             * A payment with no date is one nobody has filled in on the
             * payment plans screen yet, which is a plain fact about an
             * unfinished year rather than an error.
             */
            'plans' => $school->paymentPlans()->inUse()->with('payments')->get()
                ->map(fn (PaymentPlan $plan) => [
                    'id' => $plan->id,
                    'name' => $plan->name,
                    'paymentCount' => $plan->payments->count(),
                    'payments' => $plan->payments
                        ->map(fn (PlanPayment $payment) => [
                            'id' => $payment->id,
                            'name' => $payment->name,
                            'dueOn' => $dueDates->get($payment->id),
                        ])->values(),
                ])
                ->values(),

            'categories' => $school->feeCategories()->get()
                ->map(fn (FeeCategory $category) => ['id' => $category->id, 'name' => $category->name])
                ->values(),

            'schedules' => $schoolYear === null ? [] : $this->schedulesFor($schoolYear),

            // Which rows each grade level takes in full at enrollment.
            // Apart from the prices so the price lookup keeps its shape.
            'upfront' => $schoolYear === null ? [] : $this->upfrontFor($schoolYear),

            // The same two, for each education level's own list.
            'levelSchedules' => $schoolYear === null ? [] : $this->schedulesFor($schoolYear, true),
            'levelUpfront' => $schoolYear === null ? [] : $this->upfrontFor($schoolYear, true),

            'schoolYear' => $schoolYear === null ? null : [
                'id' => $schoolYear->id,
                'name' => $schoolYear->name,
            ],
            'schoolYears' => $school->schoolYears()->orderByDesc('starts_on')->get()
                ->map(fn (SchoolYear $year) => ['id' => $year->id, 'name' => $year->name])
                ->values(),

            /*
             * Whether last year has prices worth copying. A school's first
             * year has no year before it, so the offer is never made. An
             * action that cannot do anything is worse than no action.
             */
            'copyFrom' => $schoolYear === null ? null : $this->copyFrom($school, $schoolYear),

            'saveUrl' => route('school.fees.schedule.save'),
            'copyUrl' => route('school.fees.schedule.copy'),
            'itemsUrl' => route('school.fees.items'),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    /** Every price the person changed, written together or not at all. */
    public function save(SaveScheduleOfFeesRequest $request): RedirectResponse
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $schoolYear = $this->year($school, (int) $request->validated('school_year_id'));

        $counts = $this->saver->save(
            $school,
            $schoolYear,
            $request->validated('rows'),
            $request->validated('level_rows', []),
        );

        return back()->with('status', $this->saidPlainly($counts, $schoolYear));
    }

    /**
     * Fill this year's prices from the year before, unchanged.
     *
     * Pressed, never automatic. What lands is last year's numbers, and
     * what the school charges more for this year is still the school's to
     * type. A figure that raised itself would be a figure nobody decided.
     */
    public function copy(Request $request): RedirectResponse
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $schoolYear = $this->year($school, $request->integer('school_year_id'));

        $copied = $this->copier->copy($school, $schoolYear);

        return back()->with('status', $copied === 0
            ? "There was nothing to copy into {$schoolYear->name}."
            : "{$copied} ".($copied === 1 ? 'row was' : 'rows were')." copied into {$schoolYear->name}. Check the prices before you rely on them.");
    }

    /**
     * The grade levels on screen: every one in use, plus an archived one
     * that already has a price list in this year.
     *
     * An archived level is never offered a new list, but one it already
     * has stays visible, flagged so the screen shows it and does not let
     * it be edited.
     *
     * @return Collection<int, array{id: int, name: string, archived: bool}>
     */
    private function gradeLevelsFor(School $school, ?SchoolYear $schoolYear): Collection
    {
        $withList = $schoolYear === null
            ? []
            : $schoolYear->feeSchedules()->pluck('grade_level_id')->all();

        return $school->gradeLevels()->inTeachingOrder()
            ->where(fn (Builder $query) => $query->inUse()->orWhereIn('grade_levels.id', $withList))
            ->with('levelCategory')
            ->get()
            ->map(fn (GradeLevel $level) => [
                'id' => $level->id,
                'name' => $level->name,
                'group' => $level->levelCategory?->name,
                'groupId' => $level->level_category_id,
                'archived' => ! $level->isInUse(),
            ])
            ->values();
    }

    /**
     * Each grade level's list, and what is on it: the grade level, then
     * the row, then the plan it is priced on.
     *
     * Keyed rather than listed, so a row or a cell can be asked for
     * directly. A dozen grade levels times a hundred rows times four
     * plans is a lot of list to walk for one number, and the screen does
     * it on every keystroke.
     *
     * A row present with no prices under it is ordinary: something added
     * to a grade level's list that nobody has priced yet.
     *
     * With $educationLevels, the same for each education level's own
     * list, keyed by education level instead.
     *
     * @return array<int, array<string, array<int, int>>>
     */
    private function schedulesFor(SchoolYear $schoolYear, bool $educationLevels = false): array
    {
        $schedules = [];

        foreach ($this->listsOf($schoolYear, $educationLevels)->with('items.prices')->get() as $schedule) {
            /* @var FeeSchedule|LevelFeeSchedule $schedule */
            foreach ($schedule->items as $item) {
                $key = $this->rows->key($item->fee_item_id, $item->fee_item_option_id);

                $schedules[$this->ownerOf($schedule)][$key] = $item->prices
                    ->mapWithKeys(fn ($price) => [$price->payment_plan_id => $price->price_centavos])
                    ->all();
            }
        }

        return $schedules;
    }

    /**
     * The rows each grade level takes in full at enrollment rather than
     * spreading across the plan, as row keys under the grade level.
     *
     * @return array<int, list<string>>
     */
    private function upfrontFor(SchoolYear $schoolYear, bool $educationLevels = false): array
    {
        $upfront = [];

        foreach ($this->listsOf($schoolYear, $educationLevels)->with('items')->get() as $schedule) {
            /* @var FeeSchedule|LevelFeeSchedule $schedule */
            foreach ($schedule->items->where('paid_upon_enrollment', true) as $item) {
                $upfront[$this->ownerOf($schedule)][] = $this->rows->key($item->fee_item_id, $item->fee_item_option_id);
            }
        }

        return $upfront;
    }

    /**
     * A year's grade level lists, or its education level lists.
     *
     * @return HasMany<FeeSchedule, SchoolYear>|HasMany<LevelFeeSchedule, SchoolYear>
     */
    private function listsOf(SchoolYear $schoolYear, bool $educationLevels): HasMany
    {
        return $educationLevels ? $schoolYear->levelFeeSchedules() : $schoolYear->feeSchedules();
    }

    /** The grade level or education level a list belongs to. */
    private function ownerOf(FeeSchedule|LevelFeeSchedule $schedule): int
    {
        return $schedule instanceof LevelFeeSchedule ? $schedule->level_category_id : $schedule->grade_level_id;
    }

    /**
     * The school year being written to.
     *
     * Looked up through the school, so an id belonging to another school is
     * a 404 rather than a price written into somebody else's year.
     */
    private function year(School $school, int $id): SchoolYear
    {
        return $school->schoolYears()->findOrFail($id);
    }

    /**
     * The year whose prices are on screen: the one asked for, or the one
     * the school is currently in.
     *
     * Falling back to the active year rather than assuming it: a school
     * pricing next year while this one is still running is the whole point
     * of being able to choose.
     */
    private function shownYear(School $school, ?int $wanted): ?SchoolYear
    {
        if ($wanted !== null && $wanted !== 0) {
            $asked = $school->schoolYears()->find($wanted);

            if ($asked !== null) {
                return $asked;
            }
        }

        return $school->activeSchoolYear
            ?? $school->schoolYears()->orderByDesc('starts_on')->first();
    }

    /**
     * @return array{name: string}|null the year Copy would take from
     */
    private function copyFrom(School $school, SchoolYear $schoolYear): ?array
    {
        if (! $this->copier->isAvailable($school, $schoolYear)) {
            return null;
        }

        $previous = $this->copier->previousYear($school, $schoolYear);

        return $previous === null ? null : ['name' => $previous->name];
    }

    /**
     * What the save did, in the same terms the button offered to do it:
     * "2 items added, 1 removed, 12 prices saved."
     *
     * Added and removed are said out loud rather than folded into the
     * prices, because changing what a grade level pays for at all is a
     * bigger thing than changing what it costs. A price cleared is said
     * too, for the same reason: it stops a charge.
     *
     * @param  array{added: int, removed: int, priced: int, cleared: int, marked: int}  $counts
     */
    private function saidPlainly(array $counts, SchoolYear $schoolYear): string
    {
        $said = [];

        if ($counts['added'] > 0) {
            $said[] = $counts['added'].' '.($counts['added'] === 1 ? 'item' : 'items').' added';
        }

        if ($counts['removed'] > 0) {
            $said[] = $counts['removed'].' removed';
        }

        if ($counts['priced'] > 0) {
            $said[] = $counts['priced'].' '.($counts['priced'] === 1 ? 'price' : 'prices').' saved';
        }

        if ($counts['cleared'] > 0) {
            $said[] = $counts['cleared'].' '.($counts['cleared'] === 1 ? 'price' : 'prices').' cleared';
        }

        if ($counts['marked'] > 0) {
            $said[] = $counts['marked'].' paid-on-enrollment '.($counts['marked'] === 1 ? 'setting' : 'settings').' changed';
        }

        return $said === []
            ? 'Nothing had changed.'
            : ucfirst(implode(', ', $said))." for {$schoolYear->name}.";
    }
}
