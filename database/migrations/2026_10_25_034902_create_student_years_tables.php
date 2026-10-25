<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * A student's yearly records, and the history of every status they pass
 * through.
 *
 * The student is made once, at their first approval. Each school year they
 * take part in gets a record of its own: the grade level, section and
 * payment plan for that year, and where the student stands in it (Pending
 * enrollment, then Enrolled). A status always belongs to one year, so
 * closing a year never rewrites how its students ended it.
 *
 * Nothing about a status is ever overwritten without a trace. Every change
 * writes a row to the history: from what, to what, when, why, and who.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_years', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('grade_level_id')->constrained()->restrictOnDelete();

            /*
             * Empty until the student is enrolled. Restricted rather than
             * nulled on delete: the Sections screen refuses to remove a
             * section with students in it, and this is the backstop.
             */
            $table->foreignId('section_id')->nullable()->constrained()->restrictOnDelete();

            /*
             * The plan the parent picked, until staff confirm or change it
             * at enrollment. Restricted: a plan a student is on is hidden,
             * never deleted (see FeeSetupDependants).
             */
            $table->foreignId('payment_plan_id')->nullable()->constrained()->restrictOnDelete();

            $table->string('status', 40);
            $table->timestamps();

            // One record per student per year, however many times anything is clicked.
            $table->unique(['student_id', 'school_year_id']);
            $table->index(['school_id', 'school_year_id', 'status']);
        });

        Schema::create('student_status_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_year_id')->constrained()->cascadeOnDelete();

            // Null for the first entry, when the record is made.
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);

            // What staff typed, when they are asked for a reason.
            $table->text('reason')->nullable();

            // What the system adds so the line reads on its own: "Grade 7 - Rizal, on Quarterly".
            $table->string('note')->nullable();

            // Staff are deactivated, never deleted, so the name stays readable here.
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('changed_at');
            $table->timestamps();

            $table->index(['student_year_id', 'changed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_status_changes');
        Schema::dropIfExists('student_years');
    }
};
