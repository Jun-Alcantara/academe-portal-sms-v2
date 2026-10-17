<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * A school's school years, and the dates each of its terms runs on.
 *
 * Terms are named once on term_sets and reused; only their dates change from
 * year to year, and those dates live here. A school year therefore carries
 * one row per term of every term set actually in use.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_years', function (Blueprint $table) {
            $table->id();

            /*
             * Deliberately NOT cascadeOnDelete, unlike every other table
             * here. MySQL refuses a cascading foreign key on a column that
             * feeds a stored generated column, and active_for_school_id
             * below is worth more than a cascade nothing uses: no feature
             * deletes a school.
             */
            $table->foreignId('school_id')->constrained();
            $table->string('name');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status')->default('upcoming');
            $table->timestamps();

            /*
             * A school has only one active year at a time, and everything
             * later asks "what year are we in" expecting one answer. MySQL
             * has no partial index, so the rule is kept by a generated column
             * that is the school id while the year is active and null
             * otherwise — null rows do not collide in a unique index, so
             * closed and upcoming years are free to pile up.
             */
            $table->unsignedBigInteger('active_for_school_id')
                ->storedAs("case when status = 'active' then school_id else null end");

            $table->unique('active_for_school_id');
            $table->index(['school_id', 'status']);
        });

        Schema::create('school_year_terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('term_id')->constrained()->cascadeOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->timestamps();

            // One set of dates per term per year, never two.
            $table->unique(['school_year_id', 'term_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_year_terms');
        Schema::dropIfExists('school_years');
    }
};
