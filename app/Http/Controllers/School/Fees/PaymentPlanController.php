<?php

namespace App\Http\Controllers\School\Fees;

use App\Fees\AddStarterPaymentPlan;
use App\Fees\CopyDueDatesFromPreviousYear;
use App\Fees\FeeSetupDependants;
use App\Fees\SavePaymentPlans;
use App\Http\Controllers\Controller;
use App\Http\Requests\School\Fees\SavePaymentPlansRequest;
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
 * The ways a family can pay, the payments each one splits into, and when
 * each payment falls due in one school year.
 *
 * The names belong to the school and last every year; the dates belong to
 * the school year picked at the top of the plan. They share a screen
 * because a separate due dates screen was too hard to find, and a date
 * read beside the payment it is for needs no explaining.
 *
 * One Save covers everything changed here, names and dates alike, and says
 * how much that is before it is pressed, the same as the fee items screen.
 */
class PaymentPlanController extends Controller
{
    public function __construct(
        private readonly SavePaymentPlans $saver,
        private readonly FeeSetupDependants $dependants,
        private readonly CopyDueDatesFromPreviousYear $copier,
        private readonly AddStarterPaymentPlan $starter,
    ) {}

    public function index(Request $request): Response
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $schoolYear = $this->shownYear($school, $request->integer('year'));

        // A school arriving with no plans finds Cash already made, dated for this year.
        $this->starter->addIfNone($school, $schoolYear);

        /*
         * Keyed by plan payment id, so each payment finds its own date
         * without walking a list.
         */
        $dueDates = $schoolYear === null ? collect() : $schoolYear->planPayments()
            ->get()
            ->mapWithKeys(fn ($row) => [$row->plan_payment_id => $row->due_on->toDateString()]);

        return Inertia::render('School/Fees/Plans', [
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
                    /*
                     * Sent with the list rather than fetched when the
                     * remove button is pressed, so the warning can say
                     * what it is about to disturb the moment it opens.
                     */
                    'dependants' => $this->readableDependants($this->dependants->forPaymentPlan($plan)),
                    'removeUrl' => route('school.fees.plans.destroy', $plan),
                ])->values(),

            /*
             * The year whose dates are on screen, or null at a school with
             * no school year yet, where there is nothing to date against.
             */
            'schoolYear' => $schoolYear === null ? null : [
                'id' => $schoolYear->id,
                'name' => $schoolYear->name,
                'startsOn' => $schoolYear->starts_on->toDateString(),
                'endsOn' => $schoolYear->ends_on->toDateString(),
            ],
            'schoolYears' => $school->schoolYears()->orderByDesc('starts_on')->get()
                ->map(fn (SchoolYear $year) => ['id' => $year->id, 'name' => $year->name])
                ->values(),

            /*
             * Whether last year has anything worth copying. A school's
             * first year has no year before it, so the offer never shows.
             */
            'copyFrom' => $schoolYear === null ? null : $this->copyFrom($school, $schoolYear),

            'saveUrl' => route('school.fees.plans.save'),
            'copyUrl' => route('school.fees.plans.copy_due_dates'),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    /** Everything the person changed, names and dates, written together or not at all. */
    public function save(SavePaymentPlansRequest $request): RedirectResponse
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $yearId = $request->validated('school_year_id');

        $counts = $this->saver->save(
            $school,
            $request->validated('plans'),
            $yearId === null ? null : $this->year($school, (int) $yearId),
        );

        return back()->with('status', $this->saidPlainly($counts));
    }

    /**
     * Fill this year's dates, for every plan, from the year before, each
     * moved on a year.
     *
     * Pressed, never automatic. The school then reads every date and
     * adjusts it, which is the point: a date that filled itself in looks
     * checked when nobody has checked it.
     */
    public function copyDueDates(Request $request): RedirectResponse
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $schoolYear = $this->year($school, $request->integer('school_year_id'));

        $copied = $this->copier->copy($school, $schoolYear);

        return back()->with('status', $copied === 0
            ? "There was nothing to copy into {$schoolYear->name}."
            : "{$copied} due ".($copied === 1 ? 'date was' : 'dates were')." copied into {$schoolYear->name}. Check each one before you rely on it.");
    }

    /**
     * Remove a payment plan, hiding it if anything relies on it. Same rule
     * and same reasoning as removing a fee item. See FeeItemController.
     */
    public function destroy(PaymentPlan $plan): RedirectResponse
    {
        $relied = $this->dependants->forPaymentPlan($plan);

        if ($this->dependants->anything($relied)) {
            $plan->update(['hidden_at' => now()]);

            return back()->with(
                'status',
                "{$plan->name} has been removed from your payment plans. Students already on it are unchanged.",
            );
        }

        $name = $plan->name;
        $plan->delete();

        return back()->with('status', "{$name} has been removed.");
    }

    /**
     * What the save did, in the same words the button offered to do it.
     *
     * @param  array{added: int, updated: int}  $counts
     */
    private function saidPlainly(array $counts): string
    {
        $said = [];

        if ($counts['added'] > 0) {
            $said[] = $counts['added'].' '.($counts['added'] === 1 ? 'payment plan' : 'payment plans').' added';
        }

        if ($counts['updated'] > 0) {
            $said[] = $counts['updated'].' saved';
        }

        return $said === [] ? 'Nothing had changed.' : ucfirst(implode(', ', $said)).'.';
    }

    /**
     * @param  array<string, int>  $dependants
     * @return list<array{label: string, count: int}>
     */
    private function readableDependants(array $dependants): array
    {
        return collect($dependants)
            ->filter(fn (int $count) => $count > 0)
            ->map(fn (int $count, string $label) => ['label' => $label, 'count' => $count])
            ->values()
            ->all();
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
