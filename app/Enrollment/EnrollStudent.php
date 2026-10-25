<?php

namespace App\Enrollment;

use App\Enums\StudentStatus;
use App\Models\DiscountType;
use App\Models\School;
use App\Models\StudentYear;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Enrolling a student who is Pending enrollment: their section and plan
 * set, their status Enrolled, their discounts given and their fees written,
 * all in one transaction. Payment is not needed to be enrolled.
 *
 * The record is locked and read again first, so two staff saving the same
 * student at once cannot enroll them twice: the second is told it is done.
 */
class EnrollStudent
{
    public function __construct(
        private readonly LockStudentYear $lock,
        private readonly StudentFees $fees,
    ) {}

    /**
     * @param  array{section_id: int, payment_plan_id: int, sizes?: array<int, int>, discount_type_ids?: list<int>}  $input  checked by EnrollStudentRequest
     *
     * @throws ValidationException when the student is no longer waiting, or the year has closed
     */
    public function enroll(School $school, StudentYear $record, array $input, User $staff): StudentYear
    {
        return DB::transaction(function () use ($school, $record, $input, $staff) {
            $record = $this->lock->hold($record, StudentStatus::PendingEnrollment, 'is already enrolled for this school year.');

            $section = $school->sections()->with('gradeLevel')->findOrFail($input['section_id']);
            $plan = $school->paymentPlans()->with('payments')->findOrFail($input['payment_plan_id']);

            $record->fill(['section_id' => $section->id, 'payment_plan_id' => $plan->id]);
            $record->changeStatus(StudentStatus::Enrolled, $staff, note: "{$section->gradeLevel->name} - {$section->name}, on {$plan->name}");

            $types = $school->discountTypes()->whereKey($input['discount_type_ids'] ?? [])->get();

            foreach ($types as $type) {
                /* @var DiscountType $type */
                $record->discounts()->create([
                    'school_id' => $school->id,
                    'discount_type_id' => $type->id,
                    'name' => $type->name,
                    'given_by' => $staff->id,
                    'given_at' => now(),
                ]);
            }

            $this->fees->charge($record, $plan, $input['sizes'] ?? [], now());

            return $record;
        });
    }
}
