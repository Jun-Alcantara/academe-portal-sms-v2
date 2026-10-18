<?php

namespace App\Http\Controllers\School\Fees;

use App\Fees\CopyDueDatesFromPreviousYear;
use App\Fees\SaveDueDates;
use App\Http\Controllers\Controller;
use App\Http\Requests\School\Fees\UpdateDueDatesRequest;
use App\Models\PaymentPlan;
use App\Models\PlanPayment;
use App\Models\School;
use App\Models\SchoolYear;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * When each payment of each plan falls due, for one school year.
 *
 * Its own screen, away from the plans themselves, because it is a
 * different job done at a different time: a plan is written once, and
 * these are written again every June. Putting them together meant a
 * screen that asked for a name and a date in the same breath when only
 * one of them was ever being changed.
 */
class DueDateController extends Controller
{
    public function __construct(
        private readonly SaveDueDates $save,
        private readonly CopyDueDatesFromPreviousYear $copier,
    ) {}

    public function index(Request $request): Response
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $schoolYear = $this->shownYear($school, $request->integer('year'));

        /*
         * Keyed by plan payment id, so the screen can ask for one
         * payment's date without walking a list to find it.
         */
        $dueDates = $schoolYear === null ? collect() : $schoolYear->planPayments()
            ->get()
            ->mapWithKeys(fn ($row) => [$row->plan_payment_id => $row->due_on->toDateString()]);

        return Inertia::render('School/Fees/DueDates', [
            'plans' => $school->paymentPlans()->inUse()->with('payments')->get()
                ->map(fn (PaymentPlan $plan) => [
                    'id' => $plan->id,
                    'name' => $plan->name,
                    'payments' => $plan->payments
                        ->map(fn (PlanPayment $payment) => [
                            'id' => $payment->id,
                            'name' => $payment->name,
                            'dueOn' => $dueDates->get($payment->id),
                        ])->values(),
                ])->values(),

            'schoolYear' => $schoolYear === null ? null : [
                'id' => $schoolYear->id,
                'name' => $schoolYear->name,
            ],
            'schoolYears' => $school->schoolYears()->orderByDesc('starts_on')->get()
                ->map(fn (SchoolYear $year) => ['id' => $year->id, 'name' => $year->name])
                ->values(),

            /*
             * Whether last year has anything worth copying. A school's
             * first year has no year before it, so the button is never
             * offered — an action that cannot do anything is worse than
             * no action.
             */
            'copyFrom' => $schoolYear === null ? null : $this->copyFrom($school, $schoolYear),

            'saveUrl' => route('school.fees.due_dates.save'),
            'copyUrl' => route('school.fees.due_dates.copy'),
            'plansUrl' => route('school.fees.plans'),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    public function update(UpdateDueDatesRequest $request): RedirectResponse
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $schoolYear = $this->year($school, (int) $request->validated('school_year_id'));

        $this->save->save($school, $schoolYear, $request->validated('due_dates'));

        return back()->with('status', "Due dates for {$schoolYear->name} have been saved.");
    }

    /**
     * Fill this year's dates from the year before, each moved on a year.
     *
     * Pressed, never automatic. The school then reads every date and
     * adjusts it — which is the point: a date that filled itself in looks
     * checked when nobody has checked it.
     */
    public function copy(Request $request): RedirectResponse
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $schoolYear = $this->year($school, $request->integer('school_year_id'));

        $copied = $this->copier->copy($school, $schoolYear);

        return back()->with('status', $copied === 0
            ? "There was nothing to copy into {$schoolYear->name}."
            : "{$copied} due ".($copied === 1 ? 'date was' : 'dates were')." copied into {$schoolYear->name}. Check each one before you rely on it.");
    }

    /**
     * The school year being written to.
     *
     * Looked up through the school, so an id belonging to another school is
     * a 404 rather than a date written into somebody else's year.
     */
    private function year(School $school, int $id): SchoolYear
    {
        return $school->schoolYears()->findOrFail($id);
    }

    /**
     * The year whose due dates are on screen: the one asked for, or the
     * one the school is currently in.
     *
     * Falling back to the active year rather than assuming it: upcoming
     * years exist, and a school filling in next June's dates is the whole
     * point of being able to choose.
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
     * @return array{name: string}|null the year Copy from previous year
     *                                  would take its dates from
     */
    private function copyFrom(School $school, SchoolYear $schoolYear): ?array
    {
        if (! $this->copier->isAvailable($school, $schoolYear)) {
            return null;
        }

        $previous = $this->copier->previousYear($school, $schoolYear);

        return $previous === null ? null : ['name' => $previous->name];
    }
}
