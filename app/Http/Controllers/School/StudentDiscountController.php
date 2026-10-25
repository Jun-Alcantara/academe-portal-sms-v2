<?php

namespace App\Http\Controllers\School;

use App\Enrollment\StudentDiscounts;
use App\Http\Controllers\Controller;
use App\Http\Requests\School\Enrollment\GiveDiscountRequest;
use App\Models\Student;
use App\Models\StudentDiscount;
use App\Models\StudentYear;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Giving an enrolled student a discount, or taking one away, from their
 * page. Behind Enroll students and Give discounts both (settled on SV-028).
 */
class StudentDiscountController extends Controller
{
    public function __construct(private readonly StudentDiscounts $discounts) {}

    public function store(GiveDiscountRequest $request, Student $student, StudentYear $year): RedirectResponse
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $type = $school->discountTypes()->findOrFail($request->validated('discount_type_id'));

        $this->discounts->give($school, $year, $type, $request->user());

        return $this->toFees($student)->with('status', "{$type->name} given. {$student->fullName()}'s fees have been worked out again.");
    }

    /**
     * Removed with the others worked out again unless staff chose to keep
     * them as they are; the choice is only offered when it makes a
     * difference.
     */
    public function destroy(Request $request, Student $student, StudentYear $year, StudentDiscount $discount): RedirectResponse
    {
        $this->discounts->remove($year, $discount, $request->user(), $request->boolean('work_others_out', true));

        return $this->toFees($student)->with('status', "{$discount->name} removed. {$student->fullName()}'s fees have been updated.");
    }

    /** Back to the Fees tab, where discounts are given and removed. */
    private function toFees(Student $student): RedirectResponse
    {
        return redirect()->route('school.students.show', ['student' => $student, 'tab' => 'fees']);
    }
}
