<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * One application for one student to one school year, as a parent sent it.
 *
 * Every answer is kept in `answers`, under the key of the field it answers,
 * so a field a school adds later needs no new column. The few things the
 * system itself reads (who, for which year and grade, on which plan) are
 * copied into columns too, for the Applicants list, its search, and review.
 *
 * The plan chosen is stored, never the prices: the student is charged the
 * plan's price for their grade level at enrollment.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('level_category_id')->constrained()->restrictOnDelete();
            $table->foreignId('grade_level_id')->constrained()->restrictOnDelete();

            // Null when the school has staff pick the plan at enrollment.
            $table->foreignId('payment_plan_id')->nullable()->constrained()->restrictOnDelete();

            // "SJ-A2026-00042". The sequence restarts each school year.
            $table->string('reference');
            $table->unsignedInteger('sequence');

            $table->string('status');
            $table->string('student_category');

            $table->string('student_first_name');
            $table->string('student_last_name');
            $table->string('student_gender');
            $table->date('student_birthdate');

            $table->string('guardian_first_name');
            $table->string('guardian_last_name');
            $table->string('guardian_email');

            $table->json('answers');

            $table->timestamps();

            $table->unique(['school_id', 'reference']);
            $table->unique(['school_year_id', 'sequence']);
            $table->index(['school_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
