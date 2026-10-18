<?php

namespace App\Fees;

use App\Models\School;
use App\Models\SchoolYear;
use App\Models\SchoolYearPlanPayment;
use Illuminate\Support\Facades\DB;

/**
 * Fills a school year's due dates from the year before it, each moved on a
 * year.
 *
 * Something the school presses, never something that happens on its own. A
 * new school year starts with no dates and says it is unfinished; a date
 * that appeared by itself looks checked when nobody has checked it, and
 * nobody re-reads a field that is already filled in.
 *
 * It replaces whatever is there. Half-copying (filling only the blanks)
 * would leave a year that is part last year's dates and part this year's
 * with no way to tell which is which.
 */
class CopyDueDatesFromPreviousYear
{
    /**
     * The year before this one: the latest year that started before it did.
     * Status is deliberately not consulted, because a closed year is exactly the
     * one worth copying from.
     */
    public function previousYear(School $school, SchoolYear $schoolYear): ?SchoolYear
    {
        return $school->schoolYears()
            ->where('id', '!=', $schoolYear->id)
            ->where('starts_on', '<', $schoolYear->starts_on)
            ->orderByDesc('starts_on')
            ->first();
    }

    /**
     * Whether there is anything to copy. A school's first year has no year
     * before it, and a year before it with no dates of its own has nothing
     * to give.
     */
    public function isAvailable(School $school, SchoolYear $schoolYear): bool
    {
        $previous = $this->previousYear($school, $schoolYear);

        return $previous !== null && $previous->planPayments()->exists();
    }

    /**
     * @return int how many dates were copied
     */
    public function copy(School $school, SchoolYear $schoolYear): int
    {
        $previous = $this->previousYear($school, $schoolYear);

        if ($previous === null) {
            return 0;
        }

        return DB::transaction(function () use ($school, $schoolYear, $previous) {
            $copied = 0;

            foreach ($previous->planPayments()->get() as $source) {
                /* @var SchoolYearPlanPayment $source */
                $schoolYear->planPayments()->updateOrCreate(
                    ['plan_payment_id' => $source->plan_payment_id],
                    [
                        'school_id' => $school->id,
                        // Carbon lands 29 February on the 28th rather than
                        // refusing, which is the only sane answer here.
                        'due_on' => $source->due_on->copy()->addYear(),
                    ],
                );

                $copied++;
            }

            return $copied;
        });
    }
}
