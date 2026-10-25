<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * Students approved before yearly records existed get the record approving
 * gives them now: Pending enrollment, for the year and grade level they
 * applied for, with the plan the parent picked.
 *
 * The history entry is dated when the application was decided and names
 * who decided it, so it reads exactly as it would have.
 *
 * Written with the query builder, not the models, so it keeps working
 * however the models change later. Skips any student who already has a
 * record for the year, so running it twice adds nothing.
 */
return new class extends Migration
{
    public function up(): void
    {
        $students = DB::table('students')
            ->join('applications', 'applications.id', '=', 'students.application_id')
            ->leftJoin('student_years', function ($join) {
                $join->on('student_years.student_id', '=', 'students.id')
                    ->on('student_years.school_year_id', '=', 'applications.school_year_id');
            })
            ->whereNull('student_years.id')
            ->get([
                'students.id as student_id',
                'students.school_id',
                'applications.school_year_id',
                'applications.grade_level_id',
                'applications.payment_plan_id',
                'applications.decided_by',
                'applications.decided_at',
                'applications.reference',
            ]);

        foreach ($students as $student) {
            $now = now();
            $decidedAt = $student->decided_at ?? $now;

            $recordId = DB::table('student_years')->insertGetId([
                'school_id' => $student->school_id,
                'student_id' => $student->student_id,
                'school_year_id' => $student->school_year_id,
                'grade_level_id' => $student->grade_level_id,
                'payment_plan_id' => $student->payment_plan_id,
                'status' => 'pending_enrollment',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('student_status_changes')->insert([
                'school_id' => $student->school_id,
                'student_year_id' => $recordId,
                'from_status' => null,
                'to_status' => 'pending_enrollment',
                'note' => "Application {$student->reference} approved",
                'changed_by' => $student->decided_by,
                'changed_at' => $decidedAt,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Nothing to undo on its own: rolling back the table it wrote to takes these rows with it.
     */
    public function down(): void {}
};
