<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Which guardian looks after which student.
 *
 * A guardian is a user with no school: one account reaches every child,
 * whichever school each one attends. So this table, not the guardian's
 * account, is what ties a guardian to a school, one child at a time. A
 * school reads it only through its own students, which is what keeps a
 * guardian's other children and schools out of its sight.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guardian_student', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guardian_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();

            // As the parent wrote it on the form, e.g. "Mother". Per child, since it differs per child.
            $table->string('relationship')->nullable();

            $table->timestamps();

            $table->unique(['guardian_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guardian_student');
    }
};
