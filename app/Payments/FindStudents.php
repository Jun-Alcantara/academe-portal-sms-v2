<?php

namespace App\Payments;

use App\Models\Student;
use Illuminate\Support\Facades\DB;

/**
 * Students matching what someone typed at the counter, by name or student
 * number, with what each still owes, so the right one is easy to pick out.
 * Collect payment and Single student charge both start from it.
 */
class FindStudents
{
    /**
     * @param  string  $route  the page each match leads to, named; it takes the student
     * @return list<array{id: int, name: string, number: string|null, owed: int, url: string}>
     */
    public function matching(string $search, string $route): array
    {
        $owed = DB::table('student_installments')
            ->join('student_charges', 'student_charges.id', '=', 'student_installments.student_charge_id')
            ->join('student_years', 'student_years.id', '=', 'student_charges.student_year_id')
            ->whereColumn('student_years.student_id', 'students.id')
            ->selectRaw('COALESCE(SUM(student_installments.amount_centavos), 0) - COALESCE(SUM(student_installments.paid_centavos), 0)');

        return Student::query()
            ->matching($search)
            ->select('students.*')
            ->selectSub($owed, 'owed_centavos')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->limit(20)
            ->get()
            ->map(fn (Student $student) => [
                'id' => $student->id,
                'name' => $student->sortName(),
                'number' => $student->student_number,
                'owed' => (int) $student->owed_centavos,
                'url' => route($route, $student),
            ])
            ->all();
    }
}
