<?php

namespace App\Fees;

use App\Models\School;
use App\Models\SchoolYear;
use Illuminate\Support\Facades\DB;

/**
 * Writes when each payment of each plan falls due in one school year.
 *
 * A payment with no date is not an error — it is one nobody has filled in
 * yet, and the screen says the year is unfinished rather than pretending
 * otherwise. So a date arriving empty removes the row rather than refusing
 * the save: clearing a date the school typed by mistake has to be possible.
 */
class SaveDueDates
{
    /**
     * @param  array<int, string|null>  $dueDates  Plan payment id to an
     *                                             ISO date, or null to clear it.
     */
    public function save(School $school, SchoolYear $schoolYear, array $dueDates): void
    {
        DB::transaction(function () use ($school, $schoolYear, $dueDates) {
            foreach ($dueDates as $planPaymentId => $dueOn) {
                /*
                 * Looked up through the school, so an id belonging to
                 * another school is ignored rather than given a date in
                 * this one's year.
                 */
                $payment = $school->planPayments()->find($planPaymentId);

                if ($payment === null) {
                    continue;
                }

                $existing = $schoolYear->planPayments()
                    ->where('plan_payment_id', $payment->id);

                if ($dueOn === null || $dueOn === '') {
                    $existing->delete();

                    continue;
                }

                $schoolYear->planPayments()->updateOrCreate(
                    ['plan_payment_id' => $payment->id],
                    ['school_id' => $school->id, 'due_on' => $dueOn],
                );
            }
        });
    }
}
