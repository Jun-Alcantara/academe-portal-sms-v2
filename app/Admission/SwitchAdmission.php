<?php

namespace App\Admission;

use App\Models\School;
use App\Models\SchoolYear;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Turns a school year's admission on or off.
 *
 * Off is always allowed. On is refused for a closed year, which never
 * takes applications again, and for a year whose prices or due dates are
 * not complete, so no family ever applies to a grade level with nothing
 * to choose from. Asked under a lock on the year, so a year closing at the
 * same moment cannot be opened behind its back.
 */
class SwitchAdmission
{
    public const ERROR = 'admission';

    public function __construct(private readonly PaymentStructure $structure) {}

    /**
     * @throws ValidationException when the year cannot be opened
     */
    public function switch(School $school, SchoolYear $schoolYear, bool $open): void
    {
        DB::transaction(function () use ($school, $schoolYear, $open) {
            $year = $school->schoolYears()->whereKey($schoolYear->id)->lockForUpdate()->firstOrFail();

            if ($open && ! $year->allowsChanges()) {
                throw ValidationException::withMessages([self::ERROR => "{$year->name} is closed, so it cannot take applications."]);
            }

            if ($open && $this->structure->missing($school, $year) !== []) {
                throw ValidationException::withMessages([
                    self::ERROR => "Admission for {$year->name} cannot open yet. Fix what is listed under it first.",
                ]);
            }

            $year->update(['admission_open' => $open]);
        });
    }
}
