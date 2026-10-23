<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * A student of one school. Made when an application is approved; walk-ins
 * (SV-024) will make them too, without an application.
 *
 * The student number is "SJ-2026-0001": the school prefix, the year the
 * school year starts, and a counter that restarts each school year. The
 * counter and its year are kept apart from the number itself, because staff
 * may correct the number by hand, and the next one must still count on from
 * where the counter was rather than from whatever was typed.
 *
 * Only who the student is lives here. Everything else the parent answered
 * stays on the application it came from.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();

            // One student per application at most: approving twice must never make two.
            $table->foreignId('application_id')->nullable()->unique()->constrained()->nullOnDelete();

            // The year the student number was counted in.
            $table->foreignId('school_year_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('number_sequence');
            $table->string('student_number');

            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->string('gender');
            $table->date('birthdate');

            $table->timestamps();

            $table->unique(['school_id', 'student_number']);
            $table->unique(['school_year_id', 'number_sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
