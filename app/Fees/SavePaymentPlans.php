<?php

namespace App\Fees;

use App\Models\PaymentPlan;
use App\Models\School;
use App\Models\SchoolYear;
use Illuminate\Support\Facades\DB;

/**
 * Writes the payment plans the screen has changed, in one go, with the due
 * dates of their payments for the school year on screen.
 *
 * Only the changed ones, and all of them or none. It is the same bargain the
 * fee items screen makes, so the two screens behave alike and the Save
 * button on each can say what it is about to write.
 *
 * A payment's name lasts every year; its date belongs to one school year.
 * The dates are written after the payments, so a payment added in this same
 * save already has an id to hang its date on.
 *
 * Nothing here deletes a payment plan: a plan a student is on must never
 * disappear because a screen stopped mentioning it. Removing one is its
 * own action, behind its own warning. A plan's payments are different and
 * are deleted when the plan being saved stops carrying them.
 */
class SavePaymentPlans
{
    public function __construct(private readonly SaveDueDates $dueDates) {}

    /**
     * @param  list<array{id: int|null, name: string, payments: list<array{id: int|null, name: string, due_on?: string|null}>}>  $plans
     * @param  SchoolYear|null  $schoolYear  the year the dates are for; null at a school with no school year, where no date is written
     * @return array{added: int, updated: int} what the school can be told it did
     */
    public function save(School $school, array $plans, ?SchoolYear $schoolYear = null): array
    {
        return DB::transaction(function () use ($school, $plans, $schoolYear) {
            $added = 0;
            $updated = 0;
            $dates = [];

            foreach ($plans as $input) {
                /*
                 * Looked up through the school, so an id belonging to
                 * another school finds nothing and becomes a new row here
                 * rather than quietly editing somebody else's.
                 */
                $plan = $input['id'] === null ? null : $school->paymentPlans()->find($input['id']);

                if ($plan === null) {
                    $plan = $school->paymentPlans()->create([
                        'school_id' => $school->id,
                        'name' => $input['name'],
                    ]);
                    $added++;
                } else {
                    $plan->update(['name' => $input['name']]);
                    $updated++;
                }

                $dates += $this->syncPayments($school, $plan, $input['payments']);
            }

            if ($schoolYear !== null) {
                $this->dueDates->save($school, $schoolYear, $dates);
            }

            return ['added' => $added, 'updated' => $updated];
        });
    }

    /**
     * The plan's payments, in the order they were written.
     *
     * Matching on id rather than rebuilding the lot is what keeps a
     * payment's identity, and so the due dates recorded against it,
     * alive through a rename or a move up the list.
     *
     * @param  list<array{id: int|null, name: string, due_on?: string|null}>  $payments
     * @return array<int, string|null> each kept payment's id against the date it was sent with
     */
    private function syncPayments(School $school, PaymentPlan $plan, array $payments): array
    {
        $dates = [];

        foreach ($payments as $position => $input) {
            // Found across the school, not within this plan, so a payment
            // moved from one plan to another keeps its identity.
            $payment = $input['id'] === null ? null : $school->planPayments()->find($input['id']);

            if ($payment === null) {
                $payment = $plan->payments()->create([
                    'school_id' => $school->id,
                    'name' => $input['name'],
                    'position' => $position,
                ]);
            } else {
                $payment->update([
                    'payment_plan_id' => $plan->id,
                    'name' => $input['name'],
                    'position' => $position,
                ]);
            }

            $dates[$payment->id] = $input['due_on'] ?? null;
        }

        // Scoped to this plan, so a plan nobody is editing keeps its own.
        $plan->payments()->whereNotIn('id', array_keys($dates))->delete();

        return $dates;
    }
}
