<?php

namespace App\Http\Controllers\School\Fees;

use App\Fees\FeeSetupDependants;
use App\Fees\SavePaymentPlans;
use App\Http\Controllers\Controller;
use App\Http\Requests\School\Fees\SavePaymentPlansRequest;
use App\Models\PaymentPlan;
use App\Models\PlanPayment;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The ways a family can pay, and the payments each one splits into.
 *
 * Names only. When each payment falls due belongs to a school year and
 * changes every year, so it has a screen of its own — see
 * DueDateController. Keeping them apart is what stops this screen from
 * asking the same question twice: a plan is written once, its dates are
 * written again every June.
 *
 * One Save covers everything changed here and says how much that is
 * before it is pressed, the same as the fee items screen.
 */
class PaymentPlanController extends Controller
{
    public function __construct(
        private readonly SavePaymentPlans $saver,
        private readonly FeeSetupDependants $dependants,
    ) {}

    public function index(): Response
    {
        $school = app(CurrentSchool::class)->getOrFail();

        return Inertia::render('School/Fees/Plans', [
            'plans' => $school->paymentPlans()->inUse()->with('payments')->get()
                ->map(fn (PaymentPlan $plan) => [
                    'id' => $plan->id,
                    'name' => $plan->name,
                    'payments' => $plan->payments
                        ->map(fn (PlanPayment $payment) => [
                            'id' => $payment->id,
                            'name' => $payment->name,
                        ])->values(),
                    /*
                     * Sent with the list rather than fetched when the
                     * remove button is pressed, so the warning can say
                     * what it is about to disturb the moment it opens.
                     */
                    'dependants' => $this->readableDependants($this->dependants->forPaymentPlan($plan)),
                    'removeUrl' => route('school.fees.plans.destroy', $plan),
                ])->values(),

            'saveUrl' => route('school.fees.plans.save'),
            'dueDatesUrl' => route('school.fees.due_dates'),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    /** Everything the person changed, written together or not at all. */
    public function save(SavePaymentPlansRequest $request): RedirectResponse
    {
        $counts = $this->saver->save(
            app(CurrentSchool::class)->getOrFail(),
            $request->validated('plans'),
        );

        return back()->with('status', $this->saidPlainly($counts));
    }

    /**
     * Remove a payment plan, hiding it if anything relies on it. Same rule
     * and same reasoning as removing a fee item — see FeeItemController.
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
}
