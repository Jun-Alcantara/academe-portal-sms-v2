<?php

namespace App\Enrollment;

use App\Enums\SchoolYearStatus;
use App\Enums\StudentStatus;
use App\Models\DiscountType;
use App\Models\School;
use App\Models\StudentDiscount;
use App\Models\StudentYear;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Giving an enrolled student a discount, or taking one away, and their
 * fees following.
 *
 * Giving one always works every discount out afresh, in the school's order.
 * Removing one asks staff (settled on SV-028): work the others out again,
 * or keep the others as they are and give back only what this one took.
 * The two differ only when the student holds more than one discount on the
 * same fee item.
 */
class StudentDiscounts
{
    public const ERROR_KEY = 'discount_type_id';

    public function __construct(
        private readonly LockStudentYear $lock,
        private readonly StudentFees $fees,
    ) {}

    /**
     * @throws ValidationException when the student already holds it, may hold no more, or is not enrolled
     */
    public function give(School $school, StudentYear $record, DiscountType $type, User $staff): StudentDiscount
    {
        return DB::transaction(function () use ($school, $record, $type, $staff) {
            $record = $this->lock->hold($record, StudentStatus::Enrolled, 'is not enrolled, so their discounts cannot change.');
            $held = $record->activeDiscounts()->get();

            if ($held->contains('discount_type_id', $type->id)) {
                throw ValidationException::withMessages([self::ERROR_KEY => "{$record->student->fullName()} already has {$type->name}."]);
            }

            if ($held->isNotEmpty() && ! $school->allows_multiple_discounts) {
                throw ValidationException::withMessages([self::ERROR_KEY => self::oneOnly()]);
            }

            $discount = $record->discounts()->create([
                'school_id' => $school->id,
                'discount_type_id' => $type->id,
                'name' => $type->name,
                'given_by' => $staff->id,
                'given_at' => now(),
            ]);

            $this->fees->workOut($record);

            return $discount;
        });
    }

    /**
     * @param  bool  $workOthersOut  true to work the remaining discounts out again, false to keep their amounts
     *
     * @throws ValidationException when it was already removed, or the student is not enrolled
     */
    public function remove(StudentYear $record, StudentDiscount $discount, User $staff, bool $workOthersOut): void
    {
        DB::transaction(function () use ($record, $discount, $staff, $workOthersOut) {
            $record = $this->lock->hold($record, StudentStatus::Enrolled, 'is not enrolled, so their discounts cannot change.');
            $discount = $record->discounts()->whereKey($discount->id)->firstOrFail();

            if ($discount->isRemoved()) {
                throw ValidationException::withMessages([self::ERROR_KEY => "{$discount->name} has already been removed."]);
            }

            $discount->update(['removed_by' => $staff->id, 'removed_at' => now()]);

            $workOthersOut ? $this->fees->workOut($record) : $this->fees->giveBack($record);
        });
    }

    /**
     * Takes every discount of the given types away from the students who
     * hold them, as the school removes the types themselves (SV-012: a
     * removed discount type is removed from everyone). The others each
     * student holds are worked out again.
     *
     * Only years still open: a closed year's bills stay as they ended.
     *
     * @param  list<int>  $typeIds
     */
    public function withdraw(array $typeIds, ?User $staff): void
    {
        $holders = StudentDiscount::query()
            ->whereIn('discount_type_id', $typeIds)
            ->whereNull('removed_at')
            ->whereHas('studentYear.schoolYear', fn ($query) => $query->where('status', '!=', SchoolYearStatus::Closed))
            ->with('studentYear')
            ->get();

        foreach ($holders->groupBy('student_year_id') as $discounts) {
            StudentDiscount::query()
                ->whereKey($discounts->modelKeys())
                ->update(['removed_by' => $staff?->id, 'removed_at' => now()]);

            $this->fees->workOut($discounts->first()->studentYear);
        }
    }

    /** Said when a school that allows one discount per student is asked for a second. */
    public static function oneOnly(): string
    {
        return 'Your school gives each student one discount at most. Remove the one they have first.';
    }
}
