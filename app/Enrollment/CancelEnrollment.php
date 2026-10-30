<?php

namespace App\Enrollment;

use App\Enums\StudentStatus;
use App\Models\StudentCharge;
use App\Models\StudentDiscount;
use App\Models\StudentYear;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Undoing an enrollment made by mistake: the wrong section, the wrong plan.
 *
 * Allowed only while nothing has been paid. The year's section, fees,
 * installments and discounts go; the student, their number, the yearly
 * record and its history stay, and the record is back at Pending
 * enrollment, so staff can enroll the student again correctly. The plan
 * staff chose is kept, for the enroll screen to start from.
 *
 * The payment check asks the installments, which is where the cashier's
 * payments are written. Voiding them all lets the enrollment be cancelled.
 */
class CancelEnrollment
{
    public function __construct(private readonly LockStudentYear $lock) {}

    /**
     * @throws ValidationException when the student is not enrolled, or something has been paid
     */
    public function cancel(StudentYear $record, string $reason, User $staff): StudentYear
    {
        return DB::transaction(function () use ($record, $reason, $staff) {
            $record = $this->lock->hold($record, StudentStatus::Enrolled, 'is not enrolled for this school year.');

            if ($record->hasPayments()) {
                throw ValidationException::withMessages([
                    LockStudentYear::ERROR_KEY => "A payment has been recorded for {$record->student->fullName()} this year, so the enrollment cannot be cancelled.",
                ]);
            }

            // The installments and what each discount took go with the rows they hang off.
            StudentCharge::query()->where('student_year_id', $record->id)->delete();
            StudentDiscount::query()->where('student_year_id', $record->id)->delete();

            $record->section_id = null;
            $record->changeStatus(StudentStatus::PendingEnrollment, $staff, trim($reason), 'Enrollment cancelled');

            return $record;
        });
    }
}
