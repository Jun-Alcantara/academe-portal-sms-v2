<?php

namespace App\Fees;

use App\Models\School;
use App\Models\SchoolYear;

/**
 * Gives a school with no payment plans a ready-made Cash plan: one payment,
 * "Upon enrollment", due on the first day of the school year.
 *
 * Nearly every school takes payment in full, so it starts there rather than
 * on an empty screen. It waits for a school year, since the payment's date
 * comes from one, and it happens once: a school that removes Cash, or that
 * already made plans of its own, is never handed it again.
 */
class AddStarterPaymentPlan
{
    public function __construct(private readonly SavePaymentPlans $saver) {}

    public function addIfNone(School $school, ?SchoolYear $schoolYear): void
    {
        if ($school->starter_plan_added_at !== null) {
            return;
        }

        if (! $school->paymentPlans()->exists()) {
            if ($schoolYear === null) {
                return;
            }

            $this->saver->save($school, [[
                'id' => null,
                'name' => 'Cash',
                'payments' => [[
                    'id' => null,
                    'name' => 'Upon enrollment',
                    'due_on' => $schoolYear->starts_on->toDateString(),
                ]],
            ]], $schoolYear);
        }

        $school->update(['starter_plan_added_at' => now()]);
    }
}
