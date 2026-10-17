<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * A school's sections, e.g. "Grade 7 - Rizal".
 *
 * A section belongs to ONE school year as well as to a grade level. Next
 * year's "Grade 7 - Rizal" is a separate row, so a past year keeps its own
 * adviser and its own student list for good.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('grade_level_id')->constrained()->cascadeOnDelete();
            $table->string('name');

            /*
             * The teacher who advises this section for this year.
             *
             * Nullable and, for now, never written to: no teacher has an
             * account until staff invites exist, so setup does not ask for
             * one. Picking advisers is part of the staff work.
             */
            $table->foreignId('adviser_id')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            // Two sections of the same grade level in the same year cannot
            // share a name; the pair is how staff tell them apart.
            $table->unique(['school_year_id', 'grade_level_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sections');
    }
};
