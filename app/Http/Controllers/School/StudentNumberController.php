<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Http\Requests\School\Admission\UpdateStudentNumberRequest;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;

/**
 * Correcting a student's number by hand, behind Edit student numbers.
 *
 * Only the number changes. The counter it was made from stays as it was,
 * so the next approval still counts on from where the year had got to.
 */
class StudentNumberController extends Controller
{
    public function update(UpdateStudentNumberRequest $request, Student $student): RedirectResponse
    {
        $student->update(['student_number' => $request->validated('student_number')]);

        return back()->with('status', "{$student->fullName()}'s student number is now {$student->student_number}.");
    }
}
